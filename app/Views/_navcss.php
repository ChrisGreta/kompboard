:root{--marine:#1B3A4B;--violet:#4904FD;--vert:#1E8E3E;--rouge:#D93025;--partiel:#9A7B00;--na:#6B4E9B;--fond:#F7F7FA}
*{box-sizing:border-box}
body{margin:0;font:15px/1.45 system-ui,Segoe UI,Roboto,sans-serif;color:#1F2937;background:var(--fond)}
header.top{padding:18px 24px 0;background:var(--marine);color:#fff}
header.top h1{margin:0;font-size:20px}
header.top .sub{margin:6px 0 0;font-size:13px;opacity:.85}
.topnav{display:flex;flex-wrap:wrap;gap:4px;margin:14px 0 0}
.topnav a{padding:9px 12px;border-radius:8px 8px 0 0;color:#CBD5E1;text-decoration:none;font-size:14px}
.topnav a:hover{background:rgba(255,255,255,.1);color:#fff}
.topnav a.is-on{background:var(--fond);color:var(--marine);font-weight:600}
.topnav a.out{margin-left:auto;color:#FCA5A5}
main{padding:20px 20px 40px;max-width:1100px;margin:0 auto}
footer{padding:16px;text-align:center;font-size:12px;color:#6B7280}
@media(max-width:680px){header.top{padding:16px 16px 0}main{padding:16px 14px 32px}.topnav a{padding:8px 10px;font-size:13px}}
