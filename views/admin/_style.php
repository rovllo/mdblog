<style>
/* پنل mdblog — مستقل از CSS پنل سایت؛ اگه پنل سایت متغیرهای --surface، --accent و ... داشته باشه از همونا استفاده می‌شه */
.mdba{--a-surface:var(--mdb-a-surface,var(--surface,#1e293b));--a-surface2:var(--mdb-a-surface2,var(--surface2,#273449));--a-border:var(--mdb-a-border,var(--border,rgba(255,255,255,.09)));--a-text:var(--mdb-a-text,var(--text,#e2e8f0));--a-muted:var(--mdb-a-muted,var(--muted,#94a3b8));--a-muted2:var(--mdb-a-muted2,var(--muted2,#64748b));--a-accent:var(--mdb-a-accent,var(--accent,#f97316));--a-on-accent:var(--mdb-a-on-accent,#fff);--a-good:#22c55e;--a-ok:#f59e0b;--a-bad:#ef4444;color:var(--a-text);font-size:13px;direction:rtl;text-align:right}
.mdba *{box-sizing:border-box}
.mdba .card{background:var(--a-surface);border:1px solid var(--a-border);border-radius:12px;margin-bottom:16px}
.mdba .card-h{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px 16px;border-bottom:1px solid var(--a-border);font-weight:700;font-size:13.5px}
.mdba .card-h small{font-weight:400;color:var(--a-muted);font-size:11.5px}
.mdba .card-b{padding:16px}
.mdba .btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;border:1px solid transparent;border-radius:8px;padding:8px 14px;font-size:12.5px;font-family:inherit;cursor:pointer;text-decoration:none;line-height:1.4;white-space:nowrap;background:var(--a-surface2);color:var(--a-text)}
.mdba .btn:hover{border-color:var(--a-accent);color:var(--a-accent)}
.mdba .btn.pri{background:var(--a-accent);color:var(--a-on-accent)}
.mdba .btn.pri:hover{filter:brightness(1.1);color:var(--a-on-accent)}
.mdba .btn.out{background:transparent;border-color:var(--a-border);color:var(--a-muted)}
.mdba .btn.danger{background:rgba(239,68,68,.12);border-color:rgba(239,68,68,.3);color:#f87171}
.mdba .btn.sm{padding:5px 10px;font-size:11.5px}
.mdba .btn:disabled{opacity:.5;cursor:not-allowed}
.mdba input[type=text],.mdba input[type=datetime-local],.mdba textarea,.mdba select{width:100%;background:var(--a-surface2);border:1px solid var(--a-border);border-radius:8px;color:var(--a-text);padding:9px 12px;font-size:13px;font-family:inherit;outline:none}
.mdba input:focus,.mdba textarea:focus,.mdba select:focus{border-color:var(--a-accent)}
.mdba input[type=file]{font-size:12px;color:var(--a-muted);max-width:100%}
.mdba .ltr{direction:ltr;text-align:left}
.mdba .muted{color:var(--a-muted)}
.mdba .hint{font-size:11px;color:var(--a-muted2);margin-top:5px;line-height:1.9}
.mdba .flash{border-radius:10px;padding:11px 15px;margin-bottom:16px;font-size:13px;line-height:1.9}
.mdba .flash.ok{background:rgba(34,197,94,.1);border:1px solid rgba(34,197,94,.3);color:#4ade80}
.mdba .flash.err{background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.3);color:#f87171}
.mdba .flash.warn,.mdba .flash.info{background:rgba(245,158,11,.1);border:1px solid rgba(245,158,11,.3);color:#fbbf24}
.mdba .flash ul{margin:4px 20px 0 0;font-size:12px}
.mdba .badge{display:inline-block;font-size:11px;padding:2px 9px;border-radius:20px;white-space:nowrap}
.mdba .badge.live{background:rgba(34,197,94,.15);color:#4ade80}
.mdba .badge.sched{background:rgba(249,115,22,.15);color:#fb923c}
.mdba .badge.draft{background:rgba(100,116,139,.18);color:#94a3b8}
.mdba table{width:100%;border-collapse:collapse}
.mdba th{font-size:11.5px;color:var(--a-muted);font-weight:400;text-align:right;padding:10px 14px;border-bottom:1px solid var(--a-border)}
.mdba td{padding:11px 14px;border-bottom:1px solid var(--a-border);vertical-align:middle}
.mdba tr:last-child td{border-bottom:none}
.mdba .tbl-wrap{overflow-x:auto}
.mdba .score{display:inline-block;min-width:34px;text-align:center;font-weight:700;font-size:12px;padding:2px 8px;border-radius:6px}
.mdba .score.good{color:#4ade80;background:rgba(34,197,94,.12)}
.mdba .score.ok{color:#fbbf24;background:rgba(245,158,11,.12)}
.mdba .score.bad{color:#f87171;background:rgba(239,68,68,.12)}
.mdba .s-good{background:var(--a-good)}.mdba .s-ok{background:var(--a-ok)}.mdba .s-bad{background:var(--a-bad)}
.mdba .empty{padding:40px;text-align:center;color:var(--a-muted);line-height:2}
</style>
