<style>
.pc-booking-actions { display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; }
.pc-booking-actions__group { display:flex; align-items:center; gap:12px; flex-wrap:wrap; min-width:0; }
.pc-booking-actions__count { color:#64746b; font-size:.85rem; font-weight:500; }
.pc-booking-actions .pc-select-label { margin:0; display:inline-flex; gap:8px; align-items:center; font-size:.88rem; color:#31483c; font-weight:600; }
.pc-booking-actions input[type=checkbox], .pc-booking-dialog input[type=checkbox] { width:17px; height:17px; margin:0; flex:none; accent-color:#286d52; }
.pc-action { display:inline-flex; align-items:center; justify-content:center; gap:8px; min-height:40px; padding:9px 15px; border:1px solid #dce5df; border-radius:9px; background:#fff; color:#285c46; font:inherit; font-size:.85rem; font-weight:700; cursor:pointer; text-decoration:none; line-height:1.35; box-sizing:border-box; }
.pc-action svg { width:17px; height:17px; flex:none; }
.pc-action:hover { background:#f0f5f1; color:#214e3a; }
.pc-action--danger { color:#b42318; border-color:#eac7c3; background:#fff; }
.pc-action--danger:hover { background:#fff1ef; color:#912018; }
.pc-action--solid { color:#fff; background:#b42318; border-color:#b42318; }
.pc-action--solid:hover { background:#912018; color:#fff; }
.pc-action--primary { color:#fff; background:#286d52; border-color:#286d52; }
.pc-action--primary:hover { color:#fff; background:#205b44; }
.pc-action:disabled { opacity:.45; cursor:not-allowed; }
.pc-booking-dialog { box-sizing:border-box; width:min(480px,calc(100% - 28px)); max-height:calc(100dvh - 32px); overflow:auto; margin:auto; padding:24px; border:1px solid #e0e7e2; border-radius:18px; background:#fff; color:#203b31; box-shadow:0 20px 70px #14291e30; }
.pc-booking-dialog::backdrop { background:rgba(20,35,28,.48); }
.pc-booking-dialog h2 { font-size:1.3rem; margin:0 0 8px; line-height:1.35; }
.pc-booking-dialog p { font-size:.9rem; line-height:1.55; color:#5b6c62; margin:0 0 16px; }
.pc-dialog-top { display:flex; align-items:center; justify-content:space-between; margin-bottom:14px; }
.pc-dialog-symbol { display:grid; place-items:center; width:44px; height:44px; border-radius:12px; background:#fff0ee; color:#b42318; }
.pc-dialog-symbol svg { width:22px; height:22px; }
.pc-dialog-close { background:transparent; border:0; color:#65756b; font-size:24px; cursor:pointer; width:36px; height:36px; border-radius:8px; }
.pc-booking-dialog .pc-field { display:block; font-size:.85rem; font-weight:700; margin:0 0 8px; }
.pc-booking-dialog textarea { box-sizing:border-box; display:block; width:100%; resize:vertical; min-height:88px; border:1px solid #dce5df; padding:11px 12px; border-radius:9px; font:inherit; font-size:.9rem; margin:0 0 16px; }
.pc-booking-dialog .pc-confirm { display:flex; align-items:flex-start; gap:10px; padding:12px; border:1px solid #e5e9e6; border-radius:10px; background:#f8faf8; font-size:.84rem; line-height:1.5; color:#43564a; }
.pc-confirm input { margin-top:2px!important; }
.pc-dialog-footer { display:flex; justify-content:flex-end; gap:9px; padding-top:18px; margin-top:18px; border-top:1px solid #e8ece9; }
.pc-booking-dialog .pc-error { color:#a32319; font-size:.82rem; margin:8px 0; }
.pc-booking-detail-archive { border-color:#eadbd8; }
.pc-booking-detail-archive p { margin:5px 0 14px; }
@media(max-width:560px) { .pc-booking-actions { align-items:stretch; } .pc-booking-actions__group { width:100%; } .pc-booking-actions > .pc-action { width:100%; } .pc-booking-dialog { padding:19px; } .pc-dialog-footer > button { flex:1; } }
</style>
