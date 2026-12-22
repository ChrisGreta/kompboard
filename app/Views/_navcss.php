:root{--marine:#1B3A4B;--violet:#4904FD;--vert:#1E8E3E;--rouge:#D93025;--partiel:#9A7B00;--na:#6B4E9B;--fond:#F7F7FA;--bord:#E5E7EB;--side:222px}
*{box-sizing:border-box}
body{margin:0;padding-top:56px;font:15px/1.45 system-ui,Segoe UI,Roboto,sans-serif;color:#1F2937;background:var(--fond)}
#kbd{position:absolute;opacity:0;pointer-events:none}
.kbtop{position:fixed;top:0;left:0;right:0;height:56px;display:flex;align-items:center;gap:10px;padding:0 14px;background:#fff;border-bottom:1px solid var(--bord);z-index:50}
.kbburger{display:none;width:36px;height:36px;place-items:center;border-radius:8px;cursor:pointer}
.kbburger span{display:block;width:18px;height:2px;background:var(--marine);margin:2px 0;border-radius:2px}
.kbbrand{display:flex;align-items:center;gap:8px;text-decoration:none;color:var(--marine)}
.kblogo{width:30px;height:30px;border-radius:8px;background:var(--violet);color:#fff;display:grid;place-items:center;font-weight:700;font-size:15px}
.kbname{font-weight:600;font-size:16px;white-space:nowrap}
.kbsearch{flex:1;max-width:460px}
.kbsearch input{width:100%;height:34px;border:1px solid var(--bord);border-radius:999px;padding:0 14px;font-size:13px;background:#F9FAFB;color:#1F2937}
.kbsearch input:focus{outline:none;border-color:var(--violet);background:#fff}
.kbout{margin-left:auto;display:flex;align-items:center;gap:8px}
.kbavatar{width:32px;height:32px;border-radius:50%;background:#EDE9FE;color:var(--violet);display:grid;place-items:center;text-decoration:none}
.kbavatar:hover{background:#DDD6FE}
.kbside{background:#fff;border-right:1px solid var(--bord);padding:10px 8px 28px}
.kbside .grp{font-size:10px;letter-spacing:.08em;text-transform:uppercase;color:#9CA3AF;margin:16px 8px 6px}
.kblink{display:flex;align-items:center;gap:9px;padding:8px 10px;border-radius:8px;color:#374151;text-decoration:none;font-size:14px}
.kblink svg{flex:none;opacity:.7}
.kblink:hover{background:#F3F4F6}
.kblink.is-active{background:#F1ECFF;color:var(--violet);font-weight:600}
.kblink.is-active svg{opacity:1}
.kblink .n{margin-left:auto;font-size:11px;color:#6B7280;background:#F3F4F6;border-radius:999px;padding:1px 7px}
.kblink.sub{padding-left:34px;font-size:13px}
.kbclose{display:none}
.kbshade{display:none}
.kbcrumbs{max-width:1100px;margin:14px auto 0;padding:0 20px;font-size:13px;color:#6B7280}
.kbcrumbs a{color:var(--violet);text-decoration:none}
.kbcrumbs strong{color:var(--marine);font-weight:600}
main{padding:20px 20px 40px;max-width:1100px;margin:0 auto}
footer{padding:16px;text-align:center;font-size:12px;color:#6B7280}
@media(min-width:901px){
  body{padding-left:var(--side)}
  .kbside{position:fixed;top:56px;left:0;bottom:0;width:var(--side);overflow:auto}
}
@media(max-width:900px){
  .kbburger{display:grid}
  .kbname{display:none}
  .kbside{position:fixed;top:0;bottom:0;left:calc(-1 * var(--side));width:var(--side);z-index:60;transition:left .2s ease;overflow:auto;box-shadow:2px 0 14px rgba(15,23,42,.18)}
  #kbd:checked ~ .kbside{left:0}
  #kbd:checked ~ .kbshade{display:block;position:fixed;inset:0;background:rgba(15,23,42,.45);z-index:55}
  .kbclose{display:grid;place-items:center;width:32px;height:32px;margin:0 0 6px auto;border-radius:8px;background:#F3F4F6;color:#374151;font-size:18px;cursor:pointer}
}
#kbc{position:absolute;opacity:0;pointer-events:none}
.kbcollapse{display:none}
.kbsub>summary{list-style:none;cursor:pointer}
.kbsub>summary::-webkit-details-marker{display:none}
.kbcaret{margin-left:auto;font-size:10px;color:#9CA3AF;transition:transform .15s}
.kbsub[open]>summary .kbcaret{transform:rotate(90deg)}
.kbsub__list{display:flex;flex-direction:column;gap:2px;margin:2px 0 6px}
@media(min-width:901px){
  .kbcollapse{display:grid;place-items:center;width:22px;height:22px;margin:0 0 8px auto;border-radius:6px;background:#F3F4F6;color:#374151;cursor:pointer;font-size:12px;line-height:1}
  body:has(#kbc:checked){--side:62px}
  #kbc:checked ~ .kbside .kblink{font-size:0;justify-content:center;padding:8px 6px}
  #kbc:checked ~ .kbside .kblink .n,
  #kbc:checked ~ .kbside .kblink .kbcaret,
  #kbc:checked ~ .kbside .grp,
  #kbc:checked ~ .kbside .kbsub__list{display:none}
}
.kbtour,.kblogout button{width:100%;background:none;border:0;font:inherit;cursor:pointer;text-align:left}
.kblogout{margin:0}
.kblink--danger{color:#B42318}
.kblink--danger:hover{background:#FEF3F2}
/* Theme bleu du projet d'origine */
:root{--fond:#F4F8FB}
.kbtop{background:var(--marine);border-bottom:1px solid #12303F}
.kbburger span{background:#fff}
.kbbrand{color:#fff}
.kbname{color:#fff}
.kbsearch input{background:rgba(255,255,255,.12);border-color:rgba(255,255,255,.20);color:#fff}
.kbsearch input::placeholder{color:rgba(255,255,255,.66)}
.kbsearch input:focus{background:#fff;color:#1F2937;border-color:#fff}
.kbavatar{background:rgba(255,255,255,.16);color:#fff}
.kbavatar:hover{background:rgba(255,255,255,.28)}
.kbside{background:#F6FAFD;border-right:1px solid #DCE7F1}
.kbside .grp{color:#7A93A8}
.kblink{color:#1F3A4D}
.kblink:hover{background:#E7F0F8}
.kblink.is-active{background:#E1EDF8;color:#0A5A96}
.kblink .n{background:#E1EBF3;color:#5A7690}
.kblink--danger{color:#B42318}
.kblink--danger:hover{background:#FEF3F2}
.kbsub>summary{color:#1F3A4D}
.kblink.is-idle{cursor:default;opacity:.72}
.kblink.is-idle:hover{background:transparent}
.kbtag{margin-left:auto;font-size:10px;letter-spacing:.04em;text-transform:uppercase;color:#0A5A96;background:#E1EDF8;border-radius:999px;padding:1px 7px}
html[data-theme="dark"] .kbtop{background:#0E2430}
html[data-theme="dark"] .kbside{background:#132C3A;border-right-color:#1E3D4E}
html[data-theme="dark"] .kblink{color:#C7D8E4}
html[data-theme="dark"] .kblink:hover{background:#1B3B4C}
html[data-theme="dark"] .kblink.is-active{background:#1E4A66;color:#CFE0F0}
/* Mode sombre des pages d administration */
html[data-theme="dark"]{--fond:#0B1220;--bord:#243147;--marine:#E8EEF8}
html[data-theme="dark"] body{background:#0B1220;color:#E8EEF8}
html[data-theme="dark"] .panel{background:#131C2E;border-color:#243147}
html[data-theme="dark"] .panel h2,html[data-theme="dark"] .bcard h4{color:#E8EEF8}
html[data-theme="dark"] .panel p.sub2,html[data-theme="dark"] .panel__sub,html[data-theme="dark"] .bcard .m{color:#9FB0C3}
html[data-theme="dark"] table.t th{background:#182338;color:#A9BACB;border-bottom-color:#243147}
html[data-theme="dark"] table.t td{border-bottom-color:#1E2C44}
html[data-theme="dark"] input[type=text],html[data-theme="dark"] input[type=email],html[data-theme="dark"] input[type=password],html[data-theme="dark"] input[type=search],html[data-theme="dark"] select,html[data-theme="dark"] textarea{background:#0F1A2B;color:#E8EEF8;border-color:#243147}
html[data-theme="dark"] .btn.ghost{background:#1B2A40;color:#C7D8E4}
html[data-theme="dark"] .tag{background:#1B2A40;color:#B9C9F5}
html[data-theme="dark"] .tag.on{background:#12351F;color:#9BE3B0}
html[data-theme="dark"] .tag.off{background:#3A1512;color:#F4A9A2}
html[data-theme="dark"] .flash.success{background:#12351F;color:#9BE3B0}
html[data-theme="dark"] .flash.error{background:#3A1512;color:#F4A9A2}
html[data-theme="dark"] .ms>summary{background:#0F1A2B;border-color:#243147;color:#E8EEF8}
html[data-theme="dark"] .tabs a{color:#A9BACB}
html[data-theme="dark"] .tabs a.on{color:#CFE0F0;border-bottom-color:#CFE0F0}
html[data-theme="dark"] .tabs a.tab-buffer.on{color:#CFE0F0;border-bottom-color:#CFE0F0}
html[data-theme="dark"] .bcard{border-color:#243147}
html[data-theme="dark"] code{background:#182338;color:#CFE0F0}
html[data-theme="dark"] .grp{color:#7A93A8}
html[data-theme="dark"] footer{color:#8FA3B6}
/* Accordéons par source et cartes de formation en mode sombre */
html[data-theme="dark"] .srcacc,html[data-theme="dark"] .srccat{background:#131C2E;border-color:#243147}
html[data-theme="dark"] .srcacc>summary::before,html[data-theme="dark"] .srccat>summary::before{color:#9FB0C3}
html[data-theme="dark"] .srcacc__name,html[data-theme="dark"] .srccat__name{color:#E8EEF8}
html[data-theme="dark"] .srcacc__detail,html[data-theme="dark"] .srccat__detail{color:#9FB0C3}
html[data-theme="dark"] .srcacc__count,html[data-theme="dark"] .srccat__count{background:#1B2A40;color:#B9C9F5}
html[data-theme="dark"] .bcard .m b{color:#C7D8E4}
/* Icones d'en-tete et menu du compte */
.kbicon{position:relative;display:grid;place-items:center;width:34px;height:34px;border-radius:50%;background:rgba(255,255,255,.16);color:#fff;border:0;cursor:pointer;padding:0}
.kbicon:hover{background:rgba(255,255,255,.28)}
.kbicon.is-idle{cursor:default;opacity:.85}
.kbicon__moon{display:none}
html[data-theme="dark"] .kbicon__sun{display:none}
html[data-theme="dark"] .kbicon__moon{display:block}
.kbicon__badge{position:absolute;top:-2px;right:-2px;min-width:16px;height:16px;border-radius:999px;background:#D93025;color:#fff;font-size:10px;line-height:16px;text-align:center;padding:0 3px}
.kbuser{position:relative}
.kbuser>summary{list-style:none;cursor:pointer}
.kbuser>summary::-webkit-details-marker{display:none}
.kbpanel{position:absolute;right:0;top:42px;min-width:210px;background:#fff;border:1px solid #DCE7F1;border-radius:12px;box-shadow:0 10px 30px rgba(15,23,42,.18);padding:6px;display:flex;flex-direction:column;z-index:70}
.kbpanel a,.kbpanel button{display:block;width:100%;text-align:left;padding:8px 10px;border-radius:8px;border:0;background:none;font:inherit;font-size:13px;color:#1F3A4D;text-decoration:none;cursor:pointer}
.kbpanel a:hover,.kbpanel button:hover{background:#E7F0F8}
.kbpanel form{margin:0}
.kbpanel__danger{color:#B42318}
html[data-theme="dark"] .kbpanel{background:#132C3A;border-color:#1E3D4E}
html[data-theme="dark"] .kbpanel a,html[data-theme="dark"] .kbpanel button{color:#C7D8E4}
html[data-theme="dark"] .kbpanel a:hover,html[data-theme="dark"] .kbpanel button:hover{background:#1B3B4C}
