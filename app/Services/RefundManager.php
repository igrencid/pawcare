<?php
namespace App\Services;

use App\Models\Booking;
use App\Notifications\ServiceUpdate;
use Illuminate\Support\Facades\{Crypt,DB,Http};
use Illuminate\Support\Str;

/** Booking-first locks serialize refunds, payment reconciliation and booking transitions. */
class RefundManager
{
    public function locked(int $id, callable $callback): mixed
    {
        $bookingId=DB::table('refund_requests')->where('id',$id)->value('booking_id');
        abort_unless($bookingId,404);
        return DB::transaction(function () use ($bookingId,$id,$callback) {
            $b=Booking::withTrashed()->lockForUpdate()->findOrFail($bookingId);
            $r=DB::table('refund_requests')->where('id',$id)->lockForUpdate()->first();
            abort_unless($r && (int)$r->booking_id===$b->id,404);
            return $callback($b,$r);
        },3);
    }

    public static function cents(mixed $amount): int
    {
        $value=(string)$amount;
        if (!preg_match('/^\d{1,12}(?:\.\d{1,2})?$/D',$value)) throw new \InvalidArgumentException('Invalid monetary amount');
        [$whole,$decimal]=array_pad(explode('.',$value,2),2,'');
        return (int)$whole*100+(int)str_pad($decimal,2,'0');
    }

    private function update(object $r,array $data): void
    {
        DB::table('refund_requests')->where('id',$r->id)->update($data+['updated_at'=>now()]);
    }

    private function event(Booking $b,object $r,string $status,string $message): void
    {
        BusinessAudit::record('refund.'.$status,'booking:'.$b->id,['refund_id'=>$r->id]);
        if (!$b->trashed() && $b->customer) {
            $kind='refund_'.$status;
            $payload=['booking_id'=>$b->id,'event'=>$kind,'title'=>'Pengembalian dana PawCare','message'=>$message];
            $b->customer->notify(new ServiceUpdate($payload));
            app(NotificationOutbox::class)->enqueue($b,$kind,$payload);
        }
    }

    public function provider(Booking $booking): array
    {
        try { return app(PaymentStatusService::class)->verifiedStatus($booking); }
        catch (\Throwable $e) { abort(503,'Status pembayaran belum dapat diverifikasi. Jangan lakukan pengembalian dana; coba rekonsiliasi kembali.'); }
    }

    private function classify(Booking $b,?array $provider): string
    {
        if ($b->payment_method==='pay_at_store') return 'cash';
        abort_unless($b->payment_method==='midtrans' && $provider,422,'Metode pembayaran belum dapat ditentukan.');
        abort_unless(($provider['transaction_status']??null)==='settlement' && empty($provider['refunds']) && (!isset($provider['refund_amount']) || self::cents($provider['refund_amount'])===0),409,'Transaksi provider belum settlement atau sudah memiliki refund. Rekonsiliasi dulu.');
        $type=$provider['payment_type']??null;
        if (in_array($type,config('refunds.provider_types'),true)) return 'midtrans';
        if (in_array($type,config('refunds.manual_bank_types'),true)) return 'bank';
        abort(422,'Metode pengembalian belum didukung; hubungi pengelola untuk rekonsiliasi khusus.');
    }

    public function approve(int $id,string $amount,string $note,int $actor): void
    {
        $before=Booking::withTrashed()->findOrFail(DB::table('refund_requests')->where('id',$id)->value('booking_id'));
        $p=$before->payment_method==='midtrans'?$this->provider($before):null;
        $this->locked($id,function(Booking $b,object $r)use($amount,$note,$actor,$before,$p){
            abort_unless(in_array($r->status,['requested','under_review'],true),409);
            abort_unless($b->payment_status==='paid' && in_array($b->status,['confirmed','cancelled','rejected'],true),409,'Reservasi tidak dapat dibatalkan dengan alur ini.');
            abort_unless($b->payment_order_id===$before->payment_order_id && $b->total_price===$before->total_price,409);
            $value=self::cents($amount);
            abort_unless($value>0 && $value<=self::cents($b->total_price) && self::cents($b->total_price)===self::cents($r->paid_amount),422,'Nominal refund tidak valid.');
            $method=$this->classify($b,$p);
            $this->update($r,['status'=>'approved','approved_amount'=>$amount,'execution_method'=>$method,'provider_payment_type'=>$p['payment_type']??null,'refund_key'=>'pawcare-'.Str::uuid(),'review_note'=>$note,'reviewed_by'=>$actor,'reviewed_at'=>now(),'approved_at'=>now()]);
            if ($b->status==='confirmed') {
                $b->update(['status'=>'cancelled','payment_review_required'=>true]);
                if (!$b->trashed() && $b->customer) ServiceUpdate::deliver($b,'cancelled');
            } else $b->update(['payment_review_required'=>true]);
            $this->event($b,$r,'approved','Pengajuan disetujui sebesar Rp '.number_format((float)$amount,0,',','.').'. Reservasi dibatalkan; dana belum dikembalikan.');
        });
    }

    public function destination(int $id,int $customer,array $data): void
    {
        $this->locked($id,function(Booking $b,object $r)use($customer,$data){
            abort_unless($b->user_id===$customer && (int)$r->user_id===$customer,404);
            abort_unless($r->status==='approved' && $r->execution_method==='bank',409);
            $this->update($r,['destination_encrypted'=>Crypt::encryptString(json_encode($data,JSON_THROW_ON_ERROR))]);
            BusinessAudit::record('refund.destination_saved','booking:'.$b->id,['refund_id'=>$r->id]);
        });
    }

    /** Claim before any external action. No automatic retry on an uncertain provider response. */
    public function start(int $id): void
    {
        $before=Booking::withTrashed()->findOrFail(DB::table('refund_requests')->where('id',$id)->value('booking_id'));
        $p=$before->payment_method==='midtrans'?$this->provider($before):null;
        [$b,$r]=$this->locked($id,function(Booking $b,object $r)use($before,$p){
            abort_unless($r->status==='approved' && $b->payment_status==='paid' && in_array($b->status,['cancelled','rejected'],true),409);
            abort_unless($b->payment_order_id===$before->payment_order_id && $b->total_price===$before->total_price,409);
            abort_unless($this->classify($b,$p)===$r->execution_method && ($p['payment_type']??null)===$r->provider_payment_type,409,'Metode pembayaran berubah.');
            if ($r->execution_method==='bank') abort_unless($r->destination_encrypted,422,'Rekening tujuan belum diisi pelanggan.');
            // With API disabled, the merchant may use Midtrans MAP and reconcile the single confirmed refund.
            if ($r->execution_method==='midtrans' && !config('refunds.midtrans_api_enabled')) $r->execution_method='midtrans_dashboard';
            $this->update($r,['status'=>'processing','processing_at'=>now(),'execution_method'=>$r->execution_method]);
            $this->event($b,$r,'processing','Pengembalian dana sedang diproses. Status ini belum menyatakan dana sudah diterima.');
            return [$b,$r];
        });
        if ($r->execution_method!=='midtrans') return;
        // The durable claim is committed before this non-idempotent external operation.
        try {
            $base=filter_var(config('midtrans.is_production'),FILTER_VALIDATE_BOOLEAN)?'https://api.midtrans.com':'https://api.sandbox.midtrans.com';
            $response=Http::withBasicAuth(config('midtrans.server_key'),'')->acceptJson()->connectTimeout(3)->timeout(10)->post($base.'/v2/'.rawurlencode($b->payment_order_id).'/refund',['refund_key'=>$r->refund_key,'amount'=>(string)$r->approved_amount,'reason'=>'Pembatalan reservasi PawCare']);
            // Even HTTP 200 does not prove the bank confirmed the refund.
            if (!$response->successful()) throw new \RuntimeException('Provider response needs review');
        } catch (\Throwable $e) {
            // Keep processing and the same refund key. Never create a second payout on timeout.
            \Illuminate\Support\Facades\Log::warning('Refund requires provider reconciliation',['refund_id'=>$id,'exception'=>get_class($e)]);
        }
    }

    public function completeManual(int $id,string $reference,string $bytes,string $mime,int $actor): void
    {
        $before=Booking::withTrashed()->findOrFail(DB::table('refund_requests')->where('id',$id)->value('booking_id'));
        $p=$before->payment_method==='midtrans'?$this->provider($before):null;
        $this->locked($id,function(Booking $b,object $r)use($before,$p,$reference,$bytes,$mime,$actor){
            abort_unless($r->status==='processing' && in_array($r->execution_method,['cash','bank'],true) && $b->payment_status==='paid' && in_array($b->status,['cancelled','rejected'],true),409);
            abort_unless($b->payment_order_id===$before->payment_order_id && $b->total_price===$before->total_price && $this->classify($b,$p)===$r->execution_method && ($p['payment_type']??null)===$r->provider_payment_type,409);
            abort_if(DB::table('refund_transactions')->where('method',$r->execution_method)->where('reference',$reference)->exists(),409,'Referensi transfer sudah digunakan.');
            $this->finish($b,$r,$reference,$actor,Crypt::encryptString(base64_encode($bytes)),$mime);
        });
    }

    /** Called while the booking row is locked, using a verified GET status response only. */
    public function observeProvider(Booking $b,array $provider): void
    {
        $r=DB::table('refund_requests')->where('booking_id',$b->id)->whereIn('status',['processing','completed'])->whereIn('execution_method',['midtrans','midtrans_dashboard','bank'])->lockForUpdate()->first();
        if (!$r) return;
        if ($r->execution_method==='bank') {
            // A merchant-bank refund is not reflected in Midtrans settlement status. An unexpected provider refund needs review.
            if ($r->status==='completed' && ($provider['transaction_status']??null)==='settlement' && empty($provider['refunds'])) $b->update(['payment_review_required'=>false]);
            return;
        }
        if (!in_array($provider['transaction_status']??null,['refund','partial_refund'],true) || !is_array($provider['refunds']??null) || ($provider['payment_type']??null)!==$r->provider_payment_type) return;
        $matches=array_values(array_filter($provider['refunds'],fn($entry)=>is_array($entry)&&($r->execution_method==='midtrans_dashboard'||($entry['refund_key']??null)===$r->refund_key)));
        if ($r->execution_method==='midtrans_dashboard' && count($provider['refunds'])!==1) return;
        if (count($matches)!==1) return;
        $item=$matches[0];
        if (empty($item['bank_confirmed_at']) || empty($item['refund_chargeback_id'])) return;
        try {
            if (self::cents($item['refund_amount']??'')!==self::cents($r->approved_amount) || self::cents($provider['refund_amount']??'')!==self::cents($r->approved_amount)) return;
        } catch (\InvalidArgumentException) { return; }
        $expected=self::cents($r->approved_amount)===self::cents($b->total_price)?'refund':'partial_refund';
        if ($provider['transaction_status']!==$expected) return;
        if ($r->status==='completed') {
            if (DB::table('refund_transactions')->where('refund_request_id',$r->id)->where('reference',(string)$item['refund_chargeback_id'])->exists()) $b->update(['payment_review_required'=>false]);
            return;
        }
        $this->finish($b,$r,(string)$item['refund_chargeback_id'],null);
    }

    private function finish(Booking $b,object $r,string $reference,?int $actor,?string $proof=null,?string $mime=null): void
    {
        $amount=self::cents($r->approved_amount);
        abort_unless($amount>0 && $amount<=self::cents($b->total_price),409);
        DB::table('refund_transactions')->insert(['refund_request_id'=>$r->id,'actor_id'=>$actor,'method'=>$r->execution_method,'reference'=>$reference,'amount'=>$r->approved_amount,'proof_encrypted'=>$proof,'proof_mime'=>$mime,'confirmed_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
        $this->update($r,['status'=>'completed','completed_at'=>now(),'destination_encrypted'=>null]);
        $b->update(['payment_status'=>$amount===self::cents($b->total_price)?'refunded':'partially_refunded','payment_review_required'=>false]);
        BusinessAudit::record('refund.transaction_confirmed','booking:'.$b->id,['refund_id'=>$r->id,'amount'=>(string)$r->approved_amount,'method'=>$r->execution_method]);
        $this->event($b,$r,'completed','Pengembalian dana sebesar Rp '.number_format((float)$r->approved_amount,0,',','.').' telah dicatat selesai.');
    }
}
