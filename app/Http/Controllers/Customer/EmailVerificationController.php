<?php
namespace App\Http\Controllers\Customer;
use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
class EmailVerificationController extends Controller {
 public function send(Request $r){if($r->user()->hasVerifiedEmail())return back()->with('success','Email sudah terverifikasi.');try{$r->user()->sendEmailVerificationNotification();return back()->with('success','Tautan verifikasi telah diminta. Periksa email dan folder spam.');}catch(\Throwable $e){\Illuminate\Support\Facades\Log::warning('Email verification failed',['exception'=>get_class($e)]);return back()->with('error','Email verifikasi belum dapat dikirim. Coba kembali.');}}
 public function verify(EmailVerificationRequest $r){$r->fulfill();return redirect()->route('customer.dashboard')->with('success','Email berhasil diverifikasi.');}
}
