<?php
namespace App\Http\Controllers;
class InfoController extends Controller {
    public function show(string $page) {
        abort_unless(in_array($page, ['faq','kontak','privasi','ketentuan'], true), 404);
        return view('info.show', ['page'=>$page,'business'=>app(\App\Services\BusinessSettings::class)->values()]);
    }
}
