<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<meta name="theme-color" content="#f6f8fc" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#0e1424" media="(prefers-color-scheme: dark)">
<title>@yield('title', 'Commission plans')</title>
<style>
:root{color-scheme:light dark;--bg:#f6f8fc;--card:#fff;--ink:#14213d;--muted:#5a6785;--line:#dbe2ef;--brand:#3b4cca;--brand-ink:#fff;--teal:#0f766e;--bad:#b42318}
@media (prefers-color-scheme:dark){:root{--bg:#0e1424;--card:#151d33;--ink:#e8edf8;--muted:#9aa8c7;--line:#27324f;--brand:#7c8cff;--brand-ink:#0e1424;--teal:#5eead4;--bad:#fda29b}}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif}
header{background:var(--card);border-bottom:1px solid var(--line)}
.wrap{max-width:60rem;margin:0 auto;padding:1rem}
nav{display:flex;gap:1rem;align-items:center;flex-wrap:wrap}nav a{color:var(--ink);text-decoration:none;padding:.5rem .25rem;min-height:44px;display:inline-flex;align-items:center}
nav a[aria-current]{border-bottom:2px solid var(--brand)}nav a:hover{color:var(--brand)}nav strong{margin-right:auto}
h1{font-size:1.5rem;margin:1rem 0;text-wrap:balance}h2{font-size:1.125rem;margin:0 0 .75rem;text-wrap:balance}
.card{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:1rem;margin-bottom:1rem}
table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:.5rem;border-bottom:1px solid var(--line)}th{color:var(--muted);font-weight:600;font-size:.85rem}
td.num,th.num{text-align:right;font-variant-numeric:tabular-nums}
.tablewrap{overflow-x:auto}
label{display:block;font-size:.85rem;color:var(--muted);margin-bottom:.25rem}
input,select{font:inherit;padding:.6rem;border:1px solid var(--line);border-radius:8px;background:var(--bg);color:var(--ink);min-height:44px}
button,.btn{font:inherit;padding:.6rem 1rem;border-radius:8px;border:1px solid var(--brand);background:var(--brand);color:var(--brand-ink);cursor:pointer;min-height:44px;text-decoration:none;display:inline-flex;align-items:center}
button.ghost,.btn.ghost{background:transparent;color:var(--brand)}
button:hover,.btn:hover{filter:brightness(1.1)}button.ghost:hover,.btn.ghost:hover{background:var(--line)}
button,.btn,a,input,select{touch-action:manipulation}
button:disabled{opacity:.6;cursor:progress}
.skip{position:absolute;left:-999px;top:0;background:var(--brand);color:var(--brand-ink);padding:.5rem 1rem;z-index:10}.skip:focus{left:0}
:focus-visible{outline:3px solid var(--teal);outline-offset:2px}
.row{display:flex;gap:.75rem;flex-wrap:wrap;align-items:end}
.ok{color:var(--teal)}.err{color:var(--bad)}.muted{color:var(--muted)}
.empty{color:var(--muted);padding:.75rem 0}
</style>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header><div class="wrap"><nav aria-label="Commission plans"><strong>Commission plans</strong>
<a href="{{ route('commission-plans.dashboard') }}" @if(request()->routeIs('commission-plans.dashboard')) aria-current="page" @endif>My Team</a>
@can(config('commission-plans.back_office.admin_ability', 'manage-commission-plans'))<a href="{{ route('commission-plans.admin') }}" @if(request()->routeIs('commission-plans.admin*')) aria-current="page" @endif>Payout Runs</a>@endcan
</nav></div></header>
<main id="main" class="wrap">@yield('content')</main>
</body>
</html>
