<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>MentorAI — Find the tutor who fits how you learn</title>
<meta name="description" content="MentorAI matches students with verified tutors using AI: quiz analysis, hybrid recommendations, Urdu/English chatbot, secure payments and live classes.">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Geist:wght@300;400;500;600;700;800;900&family=Instrument+Serif:ital@0;1&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

<style>
/* ============================================================
   MentorAI — v3.1 "Lifted Slate" (light-dark, elevated)
   ============================================================ */
:root{
  /* === Elevated light-dark palette === */
  --bg:#141821;              /* page — soft graphite, not black */
  --bg-elev:#1a1f2b;         /* slightly lifted panel */
  --surface:#20252f;         /* card base */
  --surface-2:#262c38;       /* card hover / secondary surface */
  --surface-3:#2d3441;       /* raised inside cards */

  --ink:#f3f4f8;
  --ink-soft:#d7dae3;
  --muted:#9097a7;
  --muted-2:#5f6675;

  --line:rgba(255,255,255,.07);
  --line-2:rgba(255,255,255,.045);

  --violet:#8b5cf6;
  --violet-2:#a78bfa;
  --blue:#3b82f6;
  --cyan:#22d3ee;
  --pink:#ec4899;
  --lime:#a3e635;
  --amber:#fbbf24;
  --emerald:#34d399;

  --r-xs:6px;
  --r-sm:10px;
  --r:14px;
  --r-lg:20px;
  --r-xl:28px;

  --font:'Geist',system-ui,-apple-system,sans-serif;
  --serif:'Instrument Serif',Georgia,serif;
  --mono:'JetBrains Mono',monospace;

  --ease:cubic-bezier(.4,0,.2,1);
  --ease-out:cubic-bezier(.16,1,.3,1);
  --ease-spring:cubic-bezier(.34,1.56,.64,1);

  --wrap:1240px;
  --nav-h:68px;
}

*{box-sizing:border-box;margin:0;padding:0}
html{scroll-behavior:smooth;scroll-padding-top:calc(var(--nav-h) + 20px)}
body{
  font-family:var(--font);
  color:var(--ink);
  /* soft vertical lift + subtle tint */
  background:
    radial-gradient(1200px 600px at 50% -10%, rgba(139,92,246,.10), transparent 60%),
    linear-gradient(180deg,#141821 0%,#10141d 100%);
  line-height:1.6;
  -webkit-font-smoothing:antialiased;
  overflow-x:hidden;
  font-feature-settings:"ss01","cv01","cv11";
}
a{color:inherit;text-decoration:none}
img{max-width:100%;display:block}
::selection{background:var(--violet);color:#fff}

h1,h2,h3,h4{font-family:var(--font);line-height:1.05;letter-spacing:-.04em;font-weight:700}
h2{font-size:clamp(2rem,4.2vw,3.2rem);font-weight:600}
.serif{font-family:var(--serif);font-style:italic;font-weight:400;letter-spacing:-.01em}

.wrap{max-width:var(--wrap);margin:0 auto;padding:0 24px}
.sec{padding:clamp(80px,10vw,140px) 0;position:relative}
.sec-head{max-width:720px;margin-bottom:clamp(48px,6vw,80px)}
.sec-head p{color:var(--muted);margin-top:18px;font-size:1.05rem;max-width:580px;line-height:1.7}

.eyebrow{
  display:inline-flex;align-items:center;gap:8px;
  font-size:.72rem;font-weight:600;letter-spacing:.14em;text-transform:uppercase;
  color:var(--violet-2);margin-bottom:22px;
  padding:6px 14px;
  background:rgba(139,92,246,.10);
  border:1px solid rgba(139,92,246,.22);
  border-radius:99px;
  backdrop-filter:blur(8px);
}
.eyebrow::before{
  content:"";width:6px;height:6px;border-radius:50%;
  background:var(--violet-2);box-shadow:0 0 10px var(--violet-2);
}

/* Ambient noise overlay */
body::before{
  content:"";position:fixed;inset:0;z-index:9999;pointer-events:none;opacity:.02;
  background-image:url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='3'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");
  mix-blend-mode:overlay;
}

/* Scroll progress */
.scroll-progress{
  position:fixed;top:0;left:0;right:0;height:2px;z-index:10000;
  background:linear-gradient(90deg,var(--violet),var(--cyan),var(--pink));
  transform-origin:left;transform:scaleX(0);
  will-change:transform;
}

/* ============================================================
   NAV — floating command bar (lifted glass)
   ============================================================ */
.nav{
  position:sticky;top:16px;z-index:1000;
  padding:0;
  transition:top .3s var(--ease);
}
.nav.scrolled{top:8px}
.nav-inner{
  display:flex;align-items:center;justify-content:space-between;
  height:56px;
  max-width:var(--wrap);margin:0 auto;
  padding:0 8px 0 18px;
  background:rgba(26,31,43,.78);
  border:1px solid rgba(255,255,255,.08);
  border-radius:99px;
  box-shadow:
    0 8px 32px rgba(0,0,0,.28),
    inset 0 1px 0 rgba(255,255,255,.06);
  backdrop-filter:blur(24px) saturate(180%);
  -webkit-backdrop-filter:blur(24px) saturate(180%);
  transition:.3s var(--ease);
  position:relative;
  width:calc(100% - 32px);
}
.nav.scrolled .nav-inner{
  background:rgba(22,27,38,.92);
  box-shadow:
    0 12px 40px rgba(0,0,0,.4),
    inset 0 1px 0 rgba(255,255,255,.08);
}
.logo{
  display:flex;align-items:center;gap:10px;
  font-weight:700;font-size:1.05rem;letter-spacing:-.03em;color:#fff;
}
.logo-mark{
  width:32px;height:32px;border-radius:9px;
  background:linear-gradient(135deg,var(--violet),var(--cyan));
  display:grid;place-items:center;color:#fff;font-size:.9rem;
  box-shadow:0 4px 14px rgba(139,92,246,.4),inset 0 1px 0 rgba(255,255,255,.25);
  position:relative;overflow:hidden;
}
.logo-mark::after{
  content:"";position:absolute;inset:0;
  background:linear-gradient(135deg,transparent 30%,rgba(255,255,255,.4) 50%,transparent 70%);
  animation:shine 4s ease-in-out infinite;
}
@keyframes shine{0%,100%{transform:translateX(-100%)}50%,80%{transform:translateX(100%)}}

.links{display:flex;align-items:center;gap:2px;font-size:.86rem;font-weight:500;color:var(--muted)}
.links a{padding:7px 14px;border-radius:99px;transition:.2s var(--ease);position:relative}
.links a:hover{color:#fff;background:rgba(255,255,255,.06)}

.nav-cta{display:flex;gap:8px;align-items:center}

.btn{
  display:inline-flex;align-items:center;justify-content:center;gap:8px;
  font-family:var(--font);font-weight:500;font-size:.86rem;line-height:1;
  padding:11px 20px;border-radius:99px;border:1px solid transparent;
  cursor:pointer;transition:.25s var(--ease);white-space:nowrap;
  position:relative;overflow:hidden;
  transform:translate(var(--mx,0),var(--my,0));
  will-change:transform;
}
.btn:active{transform:scale(.97) translate(var(--mx,0),var(--my,0))}
.btn i{font-size:1em;line-height:0}
.btn-primary{
  background:#fff;color:#141821;font-weight:600;
  box-shadow:0 4px 14px rgba(255,255,255,.12);
}
.btn-primary:hover{background:#eceff7;box-shadow:0 8px 24px rgba(255,255,255,.2)}
.btn-ghost{background:transparent;color:var(--ink-soft);border-color:var(--line)}
.btn-ghost:hover{background:rgba(255,255,255,.06);border-color:rgba(255,255,255,.16);color:#fff}
.btn-brand{
  background:linear-gradient(135deg,var(--violet),var(--blue));color:#fff;
  box-shadow:0 4px 20px rgba(139,92,246,.4),inset 0 1px 0 rgba(255,255,255,.15);
}
.btn-brand:hover{box-shadow:0 8px 32px rgba(139,92,246,.55),inset 0 1px 0 rgba(255,255,255,.2)}
.btn-brand::after{
  content:"";position:absolute;inset:0;
  background:linear-gradient(135deg,transparent 30%,rgba(255,255,255,.2) 50%,transparent 70%);
  transform:translateX(-100%);transition:transform .6s var(--ease);
}
.btn-brand:hover::after{transform:translateX(100%)}
.nav-cta .btn{padding:9px 18px;font-size:.82rem}

.burger{
  display:none;background:none;border:0;width:36px;height:36px;
  border-radius:99px;font-size:1.15rem;color:#fff;cursor:pointer;
  align-items:center;justify-content:center;transition:.2s;
}
.burger:hover{background:rgba(255,255,255,.08)}

.links-mobile{
  position:fixed;top:calc(var(--nav-h) + 24px);left:16px;right:16px;
  background:rgba(26,31,43,.96);border:1px solid var(--line);border-radius:var(--r-lg);
  padding:10px;display:none;flex-direction:column;gap:2px;
  box-shadow:0 32px 80px rgba(0,0,0,.55);
  backdrop-filter:blur(24px);z-index:999;
}
.links-mobile.open{display:flex;animation:dropIn .25s var(--ease-out)}
.links-mobile a{padding:12px 16px;border-radius:var(--r-sm);font-weight:500;font-size:.92rem;color:var(--ink-soft)}
.links-mobile a:hover{background:rgba(255,255,255,.06);color:#fff}
@keyframes dropIn{from{opacity:0;transform:translateY(-8px) scale(.98)}to{opacity:1;transform:none}}

/* ============================================================
   HERO — aurora + orbital (lightened)
   ============================================================ */
.hero{
  position:relative;overflow:hidden;
  padding:clamp(72px,10vw,120px) 0 clamp(100px,12vw,160px);
  margin-top:calc(var(--nav-h) * -1);
  padding-top:calc(var(--nav-h) + clamp(72px,10vw,120px));
  isolation:isolate;
}
.hero-bg{position:absolute;inset:0;z-index:0;overflow:hidden}
.aurora{
  position:absolute;width:1100px;height:1100px;border-radius:50%;
  filter:blur(140px);opacity:.42;   /* softened */
  top:-400px;left:50%;transform:translateX(-50%);
  background:conic-gradient(from 0deg,#8b5cf6,#3b82f6,#22d3ee,#ec4899,#8b5cf6);
  animation:spin 30s linear infinite;
}
@keyframes spin{to{transform:translateX(-50%) rotate(360deg)}}
.aurora-2{
  position:absolute;width:800px;height:800px;border-radius:50%;
  filter:blur(150px);opacity:.3;
  bottom:-300px;right:-200px;
  background:radial-gradient(circle,#ec4899,transparent 70%);
  animation:floatY 15s ease-in-out infinite;
}
.aurora-3{
  position:absolute;width:700px;height:700px;border-radius:50%;
  filter:blur(150px);opacity:.26;
  top:100px;left:-250px;
  background:radial-gradient(circle,#22d3ee,transparent 70%);
  animation:floatY 18s ease-in-out infinite reverse;
}
@keyframes floatY{0%,100%{transform:translateY(0)}50%{transform:translateY(-40px)}}

/* Grid — subtler on lighter bg */
.hero-bg::before{
  content:"";position:absolute;inset:0;
  background-image:
    linear-gradient(rgba(255,255,255,.035) 1px,transparent 1px),
    linear-gradient(90deg,rgba(255,255,255,.035) 1px,transparent 1px);
  background-size:64px 64px;
  mask-image:radial-gradient(ellipse 70% 60% at 50% 30%,#000,transparent);
  -webkit-mask-image:radial-gradient(ellipse 70% 60% at 50% 30%,#000,transparent);
}
.hero-bg::after{
  content:"";position:absolute;top:-200px;left:50%;transform:translateX(-50%);
  width:1200px;height:600px;
  background:radial-gradient(ellipse,rgba(139,92,246,.20),transparent 60%);
  pointer-events:none;
}

.hero-inner{
  position:relative;z-index:2;
  display:grid;grid-template-columns:1.1fr .9fr;
  gap:clamp(40px,6vw,80px);align-items:center;
}

.hero-badge{
  display:inline-flex;align-items:center;gap:10px;
  padding:5px 14px 5px 6px;
  background:rgba(255,255,255,.05);
  border:1px solid rgba(255,255,255,.10);
  border-radius:99px;
  font-size:.78rem;font-weight:500;color:var(--ink-soft);
  margin-bottom:32px;
  backdrop-filter:blur(12px);
  position:relative;
}
.hero-badge::after{
  content:"";position:absolute;inset:-1px;border-radius:99px;padding:1px;
  background:linear-gradient(135deg,rgba(139,92,246,.5),transparent 40%,transparent 60%,rgba(34,211,238,.5));
  -webkit-mask:linear-gradient(#000 0 0) content-box,linear-gradient(#000 0 0);
  -webkit-mask-composite:xor;mask-composite:exclude;pointer-events:none;
}
.hero-badge b{
  display:inline-flex;align-items:center;gap:5px;
  background:linear-gradient(135deg,var(--lime),#65a30d);
  color:#141821;font-weight:700;font-size:.68rem;
  padding:3px 9px;border-radius:99px;letter-spacing:.04em;
}
.hero-badge .dot{
  width:6px;height:6px;border-radius:50%;
  background:var(--emerald);box-shadow:0 0 12px var(--emerald);
  animation:pulse 2s infinite;margin-left:2px;
}
@keyframes pulse{0%,100%{opacity:1;transform:scale(1)}50%{opacity:.5;transform:scale(1.3)}}

.hero h1{
  font-size:clamp(2.6rem,6.4vw,5rem);
  line-height:.95;
  letter-spacing:-.05em;
  font-weight:600;
  color:#fff;
  margin-bottom:28px;
}
.hero h1 .grad{
  background:linear-gradient(135deg,#a78bfa 0%,#60a5fa 35%,#22d3ee 65%,#f472b6 100%);
  background-size:200% auto;
  -webkit-background-clip:text;background-clip:text;color:transparent;
  animation:shimmer 6s linear infinite;
  font-style:italic;
  font-family:var(--serif);
  font-weight:400;
  letter-spacing:-.02em;
}
@keyframes shimmer{to{background-position:200% center}}

.hero p.lead{
  font-size:clamp(1rem,1.5vw,1.15rem);
  color:var(--muted);
  margin:0 0 36px;
  max-width:520px;
  line-height:1.75;
}

/* Command-palette styled search */
.search{
  display:flex;align-items:center;gap:6px;
  background:rgba(32,37,47,.85);
  border:1px solid var(--line);
  border-radius:var(--r);
  padding:6px 6px 6px 18px;
  max-width:560px;
  backdrop-filter:blur(20px);
  transition:.3s var(--ease);
  position:relative;
  box-shadow:0 8px 32px rgba(0,0,0,.28),inset 0 1px 0 rgba(255,255,255,.05);
}
.search:focus-within{
  border-color:rgba(139,92,246,.5);
  box-shadow:0 0 0 4px rgba(139,92,246,.15),0 8px 32px rgba(0,0,0,.28),inset 0 1px 0 rgba(255,255,255,.08);
}
.search::before{
  content:"\F52A";font-family:"bootstrap-icons";
  color:var(--muted);font-size:.95rem;flex:none;
}
.search select{
  flex:1;min-width:0;border:0;background:transparent;
  font:inherit;font-size:.92rem;padding:8px 12px;color:#fff;
  outline:none;cursor:pointer;font-weight:500;
  appearance:none;
}
.search select option{background:var(--surface);color:#fff}
.search .btn{padding:10px 18px;font-size:.85rem}

.kbd{
  display:inline-flex;align-items:center;justify-content:center;
  min-width:22px;height:22px;padding:0 5px;
  background:rgba(255,255,255,.06);
  border:1px solid rgba(255,255,255,.10);
  border-radius:5px;font-size:.72rem;font-family:var(--mono);
  color:var(--muted);margin-right:6px;
}

.hero-meta{
  display:flex;gap:22px;flex-wrap:wrap;margin-top:28px;
  font-size:.82rem;color:var(--muted);
}
.hero-meta span{display:inline-flex;align-items:center;gap:7px}
.hero-meta i{color:var(--lime);font-size:.95rem}

/* ============================================================
   MATCH CARD — lifted 3D
   ============================================================ */
.mc-wrap{position:relative;perspective:1400px}

.orbit{
  position:absolute;top:50%;left:50%;
  width:520px;height:520px;
  transform:translate(-50%,-50%);
  border-radius:50%;
  border:1px solid rgba(139,92,246,.18);
  pointer-events:none;
  animation:orbitSpin 40s linear infinite;
}
.orbit-2{
  width:680px;height:680px;
  border-color:rgba(34,211,238,.13);
  animation-duration:60s;animation-direction:reverse;
}
.orbit::before{
  content:"";position:absolute;top:-3px;left:50%;
  width:6px;height:6px;border-radius:50%;
  background:var(--violet-2);
  box-shadow:0 0 20px var(--violet-2),0 0 40px var(--violet-2);
  transform:translateX(-50%);
}
.orbit-2::before{background:var(--cyan);box-shadow:0 0 20px var(--cyan),0 0 40px var(--cyan)}
@keyframes orbitSpin{to{transform:translate(-50%,-50%) rotate(360deg)}}

.mc{
  position:relative;
  /* lifted card — lighter than bg with clear elevation */
  background:linear-gradient(180deg,rgba(40,46,58,.98),rgba(30,35,45,.98));
  border:1px solid rgba(255,255,255,.10);
  border-radius:var(--r-xl);
  padding:28px;
  backdrop-filter:blur(20px);
  box-shadow:
    0 40px 120px rgba(0,0,0,.45),
    0 12px 32px rgba(0,0,0,.35),
    0 0 0 1px rgba(255,255,255,.05) inset,
    0 1px 0 rgba(255,255,255,.10) inset;
  transform-style:preserve-3d;
  transition:transform .5s var(--ease-out);
  animation:floatCard 7s ease-in-out infinite;
  z-index:2;
}
.mc:hover{transform:rotateY(0) rotateX(0) translateY(-6px)}
@keyframes floatCard{
  0%,100%{transform:rotateY(-6deg) rotateX(3deg) translateY(0)}
  50%{transform:rotateY(-6deg) rotateX(3deg) translateY(-14px)}
}
.mc::before{
  content:"";position:absolute;inset:0;border-radius:var(--r-xl);padding:1px;
  background:linear-gradient(135deg,rgba(139,92,246,.55),rgba(34,211,238,.3) 50%,transparent 80%);
  -webkit-mask:linear-gradient(#000 0 0) content-box,linear-gradient(#000 0 0);
  -webkit-mask-composite:xor;mask-composite:exclude;pointer-events:none;
}

.mc-badge{
  position:absolute;top:-13px;left:24px;
  background:linear-gradient(135deg,var(--lime),#65a30d);
  color:#141821;font-size:.66rem;font-weight:800;letter-spacing:.08em;
  padding:5px 12px;border-radius:99px;
  box-shadow:0 8px 20px rgba(163,230,53,.35);
  text-transform:uppercase;
  display:flex;align-items:center;gap:5px;
}

.mc-top{display:flex;gap:14px;align-items:center;margin-bottom:26px;position:relative;z-index:1}
.avatar{
  width:54px;height:54px;border-radius:50%;object-fit:cover;
  background:linear-gradient(135deg,rgba(139,92,246,.35),rgba(34,211,238,.35));
  display:grid;place-items:center;font-weight:700;color:#fff;
  flex:none;font-size:1.05rem;
  border:2px solid rgba(255,255,255,.18);
  box-shadow:0 4px 16px rgba(139,92,246,.3);
}
.mc-top h3{font-size:1rem;letter-spacing:-.02em;color:#fff;font-weight:600}
.mc-top small{color:var(--muted);font-size:.8rem}

.ring{
  --p:87;
  margin-left:auto;width:72px;height:72px;border-radius:50%;
  display:grid;place-items:center;flex:none;position:relative;
  background:conic-gradient(var(--violet) calc(var(--p)*1%),rgba(255,255,255,.08) 0);
  animation:fill 1.6s var(--ease-out) both;
  box-shadow:0 0 24px rgba(139,92,246,.4);
}
.ring::before{content:"";position:absolute;inset:5px;border-radius:50%;background:#20252f}
.ring span{
  position:relative;z-index:1;
  font-weight:700;font-size:1.05rem;color:#fff;letter-spacing:-.03em;
  font-family:var(--mono);
}
@property --p{syntax:'<number>';inherits:false;initial-value:0}
@keyframes fill{from{--p:0}}

.mc-bars{display:grid;gap:16px;position:relative;z-index:1}
.mbar label{
  display:flex;justify-content:space-between;
  font-size:.78rem;color:var(--muted);margin-bottom:8px;font-weight:500;
}
.mbar label span:last-child{color:#fff;font-family:var(--mono);font-size:.76rem}
.mbar-track{height:6px;border-radius:99px;background:rgba(255,255,255,.07);overflow:hidden}
.mbar-fill{
  height:100%;border-radius:99px;width:var(--w);
  background:linear-gradient(90deg,var(--violet),var(--cyan));
  animation:grow 1.3s .3s var(--ease-out) both;transform-origin:left;
  box-shadow:0 0 12px rgba(139,92,246,.5);
}
.mbar:nth-child(2) .mbar-fill{
  background:linear-gradient(90deg,var(--emerald),#34d399);
  box-shadow:0 0 12px rgba(52,211,153,.5);
}
@keyframes grow{from{transform:scaleX(0)}}

.mc-chips{display:flex;flex-wrap:wrap;gap:7px;margin-top:22px;position:relative;z-index:1}
.mc-chips span{
  font-size:.74rem;background:rgba(139,92,246,.14);
  color:var(--violet-2);padding:5px 11px;border-radius:99px;font-weight:500;
  border:1px solid rgba(139,92,246,.22);
}
.mc-cap{
  margin-top:18px;padding-top:16px;
  border-top:1px dashed rgba(255,255,255,.10);
  font-size:.72rem;color:var(--muted-2);line-height:1.6;
  font-family:var(--mono);position:relative;z-index:1;
}

.float-card{
  position:absolute;
  background:rgba(38,44,56,.95);
  border:1px solid rgba(255,255,255,.10);
  border-radius:var(--r);
  padding:11px 14px;
  box-shadow:0 16px 40px rgba(0,0,0,.4);
  display:flex;align-items:center;gap:10px;
  font-size:.78rem;font-weight:600;color:#fff;
  backdrop-filter:blur(20px);
  animation:floatCard2 6s ease-in-out infinite;
  z-index:3;
}
.float-card i{font-size:1.1rem}
.float-card small{display:block;font-size:.66rem;font-weight:400;color:var(--muted);letter-spacing:0;margin-top:1px}
.fc-1{top:-30px;right:-20px;animation-delay:-1s}
.fc-1 i{color:var(--emerald)}
.fc-2{bottom:-30px;left:-24px;animation-delay:-3s}
.fc-2 i{color:var(--amber)}
@keyframes floatCard2{0%,100%{transform:translateY(0)}50%{transform:translateY(-10px)}}

/* ============================================================
   STATS — lifted panel
   ============================================================ */
.stats{padding:0;position:relative;z-index:3}
.stats-card{
  display:grid;grid-template-columns:repeat(4,1fr);
  background:linear-gradient(180deg,rgba(38,44,56,.95),rgba(28,33,43,.95));
  border:1px solid var(--line);
  border-radius:var(--r-xl);
  box-shadow:
    0 32px 80px rgba(0,0,0,.4),
    0 8px 24px rgba(0,0,0,.25),
    inset 0 1px 0 rgba(255,255,255,.06);
  overflow:hidden;
  backdrop-filter:blur(20px);
}
.stat{padding:36px 24px;text-align:center;position:relative;transition:background .3s}
.stat:hover{background:rgba(139,92,246,.07)}
.stat:not(:last-child)::after{
  content:"";position:absolute;right:0;top:20%;bottom:20%;width:1px;
  background:linear-gradient(180deg,transparent,rgba(255,255,255,.12),transparent);
}
.stat b{
  display:block;font-size:2.5rem;font-weight:600;
  letter-spacing:-.04em;line-height:1;color:#fff;
  font-family:var(--mono);
  background:linear-gradient(180deg,#fff,rgba(255,255,255,.72));
  -webkit-background-clip:text;background-clip:text;
}
.stat span{
  font-size:.8rem;color:var(--muted);margin-top:10px;display:block;
  font-weight:500;letter-spacing:.02em;
}

/* ============================================================
   HOW IT WORKS
   ============================================================ */
.steps{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;position:relative}
.step{
  background:rgba(32,37,47,.72);
  border:1px solid var(--line);
  border-radius:var(--r-lg);
  padding:28px 24px;position:relative;
  transition:.4s var(--ease-out);
  overflow:hidden;
  box-shadow:0 4px 14px rgba(0,0,0,.18);
}
.step::before{
  content:"";position:absolute;inset:0;
  background:radial-gradient(circle at var(--mx,50%) var(--my,50%),rgba(139,92,246,.14),transparent 60%);
  opacity:0;transition:opacity .4s var(--ease);
  pointer-events:none;
}
.step:hover{transform:translateY(-4px);border-color:rgba(139,92,246,.32);background:rgba(40,46,58,.92);box-shadow:0 14px 40px rgba(0,0,0,.3)}
.step:hover::before{opacity:1}
.step-num{
  width:48px;height:48px;border-radius:var(--r-sm);
  background:rgba(139,92,246,.12);
  border:1px solid rgba(139,92,246,.22);
  display:grid;place-items:center;margin-bottom:20px;
  font-size:1.15rem;color:var(--violet-2);
  transition:.4s var(--ease-spring);
  position:relative;z-index:1;
}
.step:hover .step-num{
  background:linear-gradient(135deg,var(--violet),var(--blue));
  color:#fff;border-color:transparent;transform:scale(1.08) rotate(-4deg);
  box-shadow:0 8px 24px rgba(139,92,246,.5);
}
.step h3{font-size:1rem;margin-bottom:8px;color:#fff;font-weight:600;position:relative;z-index:1;letter-spacing:-.02em}
.step p{font-size:.86rem;color:var(--muted);line-height:1.65;position:relative;z-index:1}

/* ============================================================
   SUBJECTS
   ============================================================ */
.subs{display:flex;flex-wrap:wrap;gap:10px}
.sub{
  display:inline-flex;align-items:center;gap:10px;
  background:rgba(32,37,47,.72);
  border:1px solid var(--line);
  padding:11px 20px;border-radius:99px;
  font-weight:500;font-size:.88rem;color:var(--ink-soft);
  transition:.3s var(--ease-out);
  position:relative;overflow:hidden;
  box-shadow:0 3px 10px rgba(0,0,0,.15);
}
.sub::before{
  content:"";position:absolute;inset:0;
  background:linear-gradient(135deg,rgba(139,92,246,.18),rgba(34,211,238,.10));
  opacity:0;transition:opacity .3s;z-index:-1;
}
.sub:hover{
  border-color:rgba(139,92,246,.42);transform:translateY(-2px);
  box-shadow:0 10px 30px rgba(139,92,246,.22);
  color:#fff;
}
.sub:hover::before{opacity:1}
.sub em{
  font-style:normal;font-size:.7rem;font-weight:700;
  background:rgba(139,92,246,.22);color:var(--violet-2);
  padding:2px 9px;border-radius:99px;
  font-family:var(--mono);
}

/* ============================================================
   TUTORS
   ============================================================ */
.grid3{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:16px}
.tc{
  background:rgba(32,37,47,.72);
  border:1px solid var(--line);border-radius:var(--r-lg);
  padding:24px;display:flex;flex-direction:column;gap:16px;
  transition:.4s var(--ease-out);
  position:relative;overflow:hidden;
  box-shadow:0 4px 14px rgba(0,0,0,.18);
}
.tc::before{
  content:"";position:absolute;inset:0;
  background:radial-gradient(circle at var(--mx,50%) var(--my,50%),rgba(139,92,246,.12),transparent 50%);
  opacity:0;transition:opacity .4s;
  pointer-events:none;
}
.tc:hover{transform:translateY(-4px);border-color:rgba(139,92,246,.32);background:rgba(40,46,58,.92);box-shadow:0 20px 50px rgba(0,0,0,.32)}
.tc:hover::before{opacity:1}
.tc-h{display:flex;gap:14px;align-items:center;position:relative;z-index:1}
.tc-h .avatar{width:50px;height:50px;font-size:.95rem}
.tc h3{font-size:.95rem;letter-spacing:-.02em;color:#fff;font-weight:600}
.tc small{color:var(--muted);font-size:.78rem}
.tag{
  align-self:flex-start;font-size:.7rem;font-weight:600;
  background:rgba(139,92,246,.14);color:var(--violet-2);
  padding:4px 11px;border-radius:99px;
  border:1px solid rgba(139,92,246,.22);letter-spacing:.02em;
  position:relative;z-index:1;
}
.meta{
  display:flex;justify-content:space-between;align-items:center;
  margin-top:auto;padding-top:16px;
  border-top:1px solid var(--line-2);
  font-size:.8rem;color:var(--muted);gap:10px;
  position:relative;z-index:1;
}
.meta .star{color:var(--amber);font-weight:600}
.meta .rate{font-weight:700;font-size:1.05rem;color:#fff;letter-spacing:-.02em;font-family:var(--mono)}
.meta .rate small{font-weight:400;font-size:.66rem;color:var(--muted);font-family:var(--font)}

/* ============================================================
   FEATURES BENTO
   ============================================================ */
.bento{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}
.ft{
  background:rgba(32,37,47,.72);
  border:1px solid var(--line);border-radius:var(--r-lg);
  padding:32px 28px;transition:.4s var(--ease-out);
  position:relative;overflow:hidden;
  box-shadow:0 4px 14px rgba(0,0,0,.18);
}
.ft::before{
  content:"";position:absolute;inset:0;
  background:radial-gradient(circle at var(--mx,50%) var(--my,50%),rgba(139,92,246,.12),transparent 50%);
  opacity:0;transition:opacity .4s;pointer-events:none;
}
.ft:hover{transform:translateY(-3px);border-color:rgba(139,92,246,.28);background:rgba(40,46,58,.92);box-shadow:0 14px 40px rgba(0,0,0,.28)}
.ft:hover::before{opacity:1}
.ft-icon{
  width:44px;height:44px;border-radius:var(--r-sm);
  background:rgba(139,92,246,.12);
  border:1px solid rgba(139,92,246,.22);
  color:var(--violet-2);
  display:grid;place-items:center;font-size:1.1rem;margin-bottom:18px;
  position:relative;z-index:1;
}
.ft h3{font-size:1rem;margin-bottom:8px;color:#fff;font-weight:600;letter-spacing:-.02em;position:relative;z-index:1}
.ft p{font-size:.88rem;color:var(--muted);line-height:1.65;position:relative;z-index:1}
.ft.big{
  grid-column:span 2;
  background:linear-gradient(135deg,rgba(139,92,246,.20),rgba(34,211,238,.10));
  border-color:rgba(139,92,246,.30);
}
.ft.big::after{
  content:"";position:absolute;width:400px;height:400px;border-radius:50%;
  background:radial-gradient(circle,rgba(139,92,246,.32),transparent 70%);
  top:-180px;right:-100px;pointer-events:none;
  animation:floatY 8s ease-in-out infinite;
}
.ft.big .ft-icon{background:rgba(255,255,255,.10);color:#fff;border-color:rgba(255,255,255,.18)}
.ft.big h3{font-size:1.25rem}
.ft.big p{color:var(--ink-soft);max-width:480px}
.ft.big code{
  display:inline-block;margin-top:20px;
  background:rgba(0,0,0,.35);border:1px solid rgba(255,255,255,.12);
  padding:10px 16px;border-radius:8px;
  font-family:var(--mono);font-size:.78rem;color:var(--violet-2);
  position:relative;z-index:1;
  box-shadow:inset 0 1px 0 rgba(255,255,255,.06);
}

/* ============================================================
   REVIEWS
   ============================================================ */
.rv{
  background:rgba(32,37,47,.72);
  border:1px solid var(--line);border-radius:var(--r-lg);
  padding:28px;transition:.4s var(--ease-out);position:relative;
  overflow:hidden;
  box-shadow:0 4px 14px rgba(0,0,0,.18);
}
.rv::before{
  content:"“";font-family:var(--serif);font-size:6rem;line-height:.7;
  color:rgba(139,92,246,.18);position:absolute;top:20px;right:24px;
}
.rv:hover{transform:translateY(-3px);border-color:rgba(139,92,246,.32);background:rgba(40,46,58,.92);box-shadow:0 20px 50px rgba(0,0,0,.32)}
.rv .stars{color:var(--amber);letter-spacing:3px;font-size:.85rem;margin-bottom:14px}
.rv p{margin:0 0 22px;font-size:.92rem;color:var(--ink-soft);line-height:1.7;position:relative;z-index:1}
.rv b{display:block;font-size:.88rem;font-weight:600;color:#fff}
.rv small{color:var(--muted);font-size:.78rem}

/* ============================================================
   FAQ
   ============================================================ */
.faq{max-width:840px;margin:0 auto}
details{
  background:rgba(32,37,47,.72);
  border:1px solid var(--line);border-radius:var(--r);
  margin-bottom:10px;overflow:hidden;
  transition:.3s var(--ease);
  box-shadow:0 3px 10px rgba(0,0,0,.15);
}
details:hover{border-color:rgba(255,255,255,.14);background:rgba(40,46,58,.85)}
details[open]{border-color:rgba(139,92,246,.42);background:rgba(40,46,58,.95)}
summary{
  cursor:pointer;list-style:none;
  display:flex;justify-content:space-between;gap:16px;align-items:center;
  padding:20px 24px;font-weight:500;font-size:.95rem;color:#fff;
  letter-spacing:-.01em;
}
summary::-webkit-details-marker{display:none}
summary::after{
  content:"\F64D";font-family:"bootstrap-icons";font-size:.9rem;
  color:var(--muted);transition:transform .3s var(--ease-out);flex:none;
}
details[open] summary::after{transform:rotate(180deg);color:var(--violet-2)}
details p{
  padding:0 24px 22px;color:var(--muted);font-size:.9rem;line-height:1.7;
  animation:slideDown .3s var(--ease-out);
}
@keyframes slideDown{from{opacity:0;transform:translateY(-6px)}to{opacity:1;transform:none}}

/* ============================================================
   CTA
   ============================================================ */
.cta{
  position:relative;overflow:hidden;
  background:linear-gradient(135deg,rgba(139,92,246,.20),rgba(34,211,238,.10));
  border:1px solid rgba(139,92,246,.30);
  border-radius:var(--r-xl);
  padding:clamp(60px,9vw,110px) clamp(28px,6vw,72px);
  text-align:center;isolation:isolate;
  box-shadow:0 40px 120px rgba(139,92,246,.18),inset 0 1px 0 rgba(255,255,255,.08);
}
.cta::before{
  content:"";position:absolute;inset:-50%;z-index:-1;
  background:conic-gradient(from 0deg,transparent 0deg,rgba(139,92,246,.22) 90deg,transparent 180deg,rgba(34,211,238,.16) 270deg,transparent 360deg);
  animation:spin 20s linear infinite;
}
.cta h2{
  color:#fff;font-size:clamp(1.9rem,4.5vw,3.4rem);
  max-width:720px;margin:0 auto;line-height:1.1;font-weight:600;
}
.cta p{color:var(--muted);margin:22px auto 40px;max-width:540px;font-size:1.02rem;line-height:1.7}
.cta-row{display:flex;gap:12px;justify-content:center;flex-wrap:wrap}

/* ============================================================
   FOOTER
   ============================================================ */
footer{padding:72px 0 40px;color:var(--muted);font-size:.86rem;border-top:1px solid var(--line);margin-top:40px}
.footer-top{display:flex;justify-content:space-between;gap:40px;flex-wrap:wrap;align-items:flex-start;padding-bottom:48px;border-bottom:1px solid var(--line)}
.footer-brand{max-width:340px}
.footer-brand p{margin-top:16px;color:var(--muted);font-size:.86rem;line-height:1.7}
.footer-cols{display:flex;gap:64px;flex-wrap:wrap}
.fcol h4{font-size:.72rem;text-transform:uppercase;letter-spacing:.12em;color:var(--ink-soft);margin-bottom:18px;font-weight:600}
.fcol a{display:block;padding:7px 0;color:var(--muted);transition:.2s;font-size:.86rem}
.fcol a:hover{color:var(--violet-2)}
.footer-bottom{padding-top:32px;display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;font-size:.8rem;color:var(--muted-2)}

/* ============================================================
   REVEAL
   ============================================================ */
.reveal{opacity:0;transform:translateY(28px);transition:opacity .8s var(--ease-out),transform .8s var(--ease-out)}
.reveal.in{opacity:1;transform:none}

/* ============================================================
   Responsive
   ============================================================ */
@media (max-width:1024px){
  .hero-inner{grid-template-columns:1fr;gap:72px}
  .mc-wrap{max-width:520px;margin:0 auto}
  .orbit,.orbit-2{display:none}
  .bento{grid-template-columns:1fr 1fr}
  .ft.big{grid-column:span 2}
}
@media (max-width:860px){
  .links{display:none}
  .burger{display:inline-flex}
  .nav-cta .hide-s{display:none}
  .steps{grid-template-columns:repeat(2,1fr)}
  .stats-card{grid-template-columns:repeat(2,1fr)}
  .stat:nth-child(2)::after{display:none}
  .stat:nth-child(-n+2){border-bottom:1px solid var(--line)}
}
@media (max-width:640px){
  .wrap{padding:0 20px}
  .sec{padding:72px 0}
  .steps,.bento,.grid3{grid-template-columns:1fr}
  .ft.big{grid-column:auto}
  .search{flex-direction:column;align-items:stretch;padding:8px;border-radius:var(--r)}
  .search::before{display:none}
  .search select{padding:12px 14px;background:rgba(255,255,255,.05);border-radius:8px}
  .search .btn{width:100%;justify-content:center}
  .stats-card{grid-template-columns:1fr}
  .stat:not(:last-child)::after{display:none}
  .stat:not(:last-child){border-bottom:1px solid var(--line)}
  .float-card{display:none}
  .mc{transform:none;animation:none}
  .mc:hover{transform:translateY(-4px)}
  .cta-row{flex-direction:column}
  .cta-row .btn{width:100%}
  .footer-cols{gap:40px}
  .footer-bottom{flex-direction:column;align-items:flex-start}
}

@media (prefers-reduced-motion:reduce){
  *,*::before,*::after{
    animation-duration:.001ms!important;
    transition-duration:.001ms!important;
    animation-iteration-count:1!important;
    scroll-behavior:auto!important;
  }
  .reveal{opacity:1;transform:none}
  .mc{animation:none;transform:none}
}
</style>
</head>
<body>
@php
  $S = $stats ?? [];
  $fmt = fn($n) => $n >= 1000 ? number_format($n/1000, 1).'k' : $n;
  $top = $tutors[0] ?? null;
  $demoSubjects = ['Mathematics','Computer Science','Physics','English','Chemistry','Data Science'];
  $subjectList = !empty($subjects) ? $subjects : array_map(fn($n) => ['name'=>$n,'total'=>0], $demoSubjects);
  $login = route('Auth.loginpage');
@endphp

<div class="scroll-progress" id="scrollProgress"></div>

{{-- ============ NAV ============ --}}
<header class="nav" id="nav">
  <div class="nav-inner">
    <a href="#top" class="logo">
      <span class="logo-mark"><i class="bi bi-stars"></i></span>
      MentorAI
    </a>
    <nav class="links" aria-label="Primary">
      <a href="#how">How it works</a>
      <a href="#tutors">Tutors</a>
      <a href="#features">Features</a>
      <a href="#faq">FAQ</a>
    </nav>
    <div class="nav-cta">
      <a href="{{ $login }}" class="btn btn-ghost hide-s">Log in</a>
      <a href="{{ $login }}" class="btn btn-primary">Get started <i class="bi bi-arrow-right"></i></a>
      <button class="burger" id="burger" aria-label="Open menu" aria-expanded="false" aria-controls="links">
        <i class="bi bi-list"></i>
      </button>
    </div>
  </div>
  <nav class="links-mobile" id="links" aria-label="Mobile">
    <a href="#how">How it works</a>
    <a href="#tutors">Tutors</a>
    <a href="#features">Features</a>
    <a href="#faq">FAQ</a>
    @if(empty($dashboardUrl))
      <a href="{{ $login }}">Log in</a>
    @endif
  </nav>
</header>

<main id="top">

{{-- ============ HERO ============ --}}
<section class="hero">
  <div class="hero-bg" aria-hidden="true">
    <div class="aurora"></div>
    <div class="aurora-2"></div>
    <div class="aurora-3"></div>
  </div>

  <div class="wrap hero-inner">
    <div class="reveal">
      <div class="hero-badge">
        <b><i class="bi bi-stars"></i>NEW</b>
        <span class="dot"></span>
        AI tutor matching · English &amp; Urdu
      </div>
      <h1>
        Find the tutor who fits <span class="grad serif">how you learn.</span>
      </h1>
      <p class="lead">
        Take a quick quiz, discover your weak topics, and get verified tutors ranked by match percentage. Book, pay and learn live — all in one place.
      </p>

      <form class="search" action="{{ $login }}" method="get">
        <select name="subject" aria-label="Choose a subject">
          <option value="">What do you want to learn?</option>
          @foreach($subjectList as $s)<option>{{ $s['name'] }}</option>@endforeach
        </select>
        <span class="kbd hide-s">⌘K</span>
        <button class="btn btn-brand" type="submit"><i class="bi bi-search"></i>Find tutors</button>
      </form>

      <div class="hero-meta">
        <span><i class="bi bi-patch-check-fill"></i>Admin-verified tutors</span>
        <span><i class="bi bi-shield-lock-fill"></i>Secure Safepay payments</span>
        <span><i class="bi bi-stars"></i>92% match accuracy</span>
      </div>
    </div>

    <div class="mc-wrap reveal">
      <div class="orbit"></div>
      <div class="orbit orbit-2"></div>

      <div class="float-card fc-1">
        <i class="bi bi-check-circle-fill"></i>
        <div>Booking confirmed<small>2 min ago</small></div>
      </div>
      <div class="float-card fc-2">
        <i class="bi bi-lightning-charge-fill"></i>
        <div>92% match found<small>AI recommendation</small></div>
      </div>

      <aside class="mc" aria-label="Example match card">
        <div class="mc-badge"><i class="bi bi-star-fill"></i>Top match</div>
        <div class="mc-top">
          @if($top && $top['photo'])
            <img class="avatar" src="{{ $top['photo'] }}" alt="">
          @else
            <div class="avatar">{{ strtoupper(substr($top['name'] ?? 'M', 0, 1)) }}</div>
          @endif
          <div>
            <h3>{{ $top['name'] ?? 'Your best match' }}</h3>
            <small>{{ $top['subject'] ?? 'Data Structures & Algorithms' }}@if(!empty($top['rate'])) · ${{ rtrim(rtrim(number_format($top['rate'],2),'0'),'.') }}/hr @endif</small>
          </div>
          <div class="ring" style="--p:87"><span>87%</span></div>
        </div>
        <div class="mc-bars">
          <div class="mbar">
            <label><span>Content-based · 60%</span><span>91%</span></label>
            <div class="mbar-track"><div class="mbar-fill" style="--w:91%"></div></div>
          </div>
          <div class="mbar">
            <label><span>Collaborative · 40%</span><span>80%</span></label>
            <div class="mbar-track"><div class="mbar-fill" style="--w:80%"></div></div>
          </div>
        </div>
        <div class="mc-chips">
          <span>Covers Linked Lists</span>
          <span>Within budget</span>
          <span>Speaks Urdu</span>
        </div>
        <div class="mc-cap">
          match = 0.6 × content + 0.4 × collaborative
        </div>
      </aside>
    </div>
  </div>
</section>

{{-- ============ STATS ============ --}}
<section class="stats" aria-label="Platform numbers">
  <div class="wrap">
    <div class="stats-card reveal">
      <div class="stat"><b data-count="{{ $S['tutors'] ?? 0 }}" data-suffix="">{{ $fmt($S['tutors'] ?? 0) }}</b><span>Verified tutors</span></div>
      <div class="stat"><b data-count="{{ $S['students'] ?? 0 }}" data-suffix="">{{ $fmt($S['students'] ?? 0) }}</b><span>Active students</span></div>
      <div class="stat"><b data-count="{{ $S['sessions'] ?? 0 }}" data-suffix="">{{ $fmt($S['sessions'] ?? 0) }}</b><span>Sessions completed</span></div>
      <div class="stat"><b>{{ ($S['reviews'] ?? 0) > 0 ? number_format($S['rating'],1).'★' : '—' }}</b><span>Average rating</span></div>
    </div>
  </div>
</section>

{{-- ============ HOW IT WORKS ============ --}}
<section class="sec" id="how">
  <div class="wrap">
    <div class="sec-head reveal">
      <div class="eyebrow">How it works</div>
      <h2>From “where do I start?” <br>to your <span class="serif" style="color:var(--violet-2)">first class.</span></h2>
      <p>Four steps. No guesswork. Just the right tutor, right when you need them.</p>
    </div>
    <div class="steps">
      <div class="step reveal" data-spotlight>
        <div class="step-num"><i class="bi bi-clipboard2-pulse"></i></div>
        <h3>Take a quiz</h3>
        <p>Pick a subject. We find the exact topics you are weak in.</p>
      </div>
      <div class="step reveal" data-spotlight>
        <div class="step-num"><i class="bi bi-stars"></i></div>
        <h3>Get matched</h3>
        <p>AI ranks tutors by subject, budget, language and your weak areas.</p>
      </div>
      <div class="step reveal" data-spotlight>
        <div class="step-num"><i class="bi bi-calendar2-check"></i></div>
        <h3>Book and pay</h3>
        <p>Send a request. After the tutor accepts, pay securely by card.</p>
      </div>
      <div class="step reveal" data-spotlight>
        <div class="step-num"><i class="bi bi-camera-video"></i></div>
        <h3>Learn live</h3>
        <p>Join a video class with chat and screen sharing, then leave a review.</p>
      </div>
    </div>
  </div>
</section>

{{-- ============ SUBJECTS ============ --}}
<section class="sec" style="padding-top:0">
  <div class="wrap">
    <div class="sec-head reveal">
      <div class="eyebrow">Subjects</div>
      <h2>Learn what you need.</h2>
    </div>
    <div class="subs reveal">
      @foreach($subjectList as $s)
        <a class="sub" href="{{ $login }}?subject={{ urlencode($s['name']) }}">
          {{ $s['name'] }}
          @if($s['total'])<em>{{ $s['total'] }}</em>@endif
        </a>
      @endforeach
    </div>
  </div>
</section>

{{-- ============ TUTORS ============ --}}
@if(!empty($tutors))
<section class="sec" id="tutors" style="padding-top:0">
  <div class="wrap">
    <div class="sec-head reveal">
      <div class="eyebrow">Top tutors</div>
      <h2>Meet some of our tutors.</h2>
      @if(($price['min'] ?? 0) > 0)
        <p>Rates from ${{ rtrim(rtrim(number_format($price['min'],2),'0'),'.') }} to ${{ rtrim(rtrim(number_format($price['max'],2),'0'),'.') }} per hour. Every profile is verified by an admin.</p>
      @endif
    </div>
    <div class="grid3">
      @foreach($tutors as $t)
      <a class="tc reveal" href="{{ $login }}" data-spotlight>
        <div class="tc-h">
          @if($t['photo'])
            <img class="avatar" src="{{ $t['photo'] }}" alt="{{ $t['name'] }}" loading="lazy">
          @else
            <div class="avatar">{{ strtoupper(substr($t['name'], 0, 1)) }}</div>
          @endif
          <div><h3>{{ $t['name'] }}</h3><small>{{ $t['profile'] }}</small></div>
        </div>
        <span class="tag">{{ $t['subject'] }}</span>
        @if($t['spec'])<small style="color:var(--muted)">{{ \Illuminate\Support\Str::limit($t['spec'], 70) }}</small>@endif
        <div class="meta">
          <span>
            @if($t['rating'])<span class="star">★ {{ number_format($t['rating'],1) }}</span> ({{ $t['reviews'] }})@else New @endif
            @if($t['exp']) · {{ $t['exp'] }} yrs @endif
          </span>
          <span class="rate">@if($t['rate'])${{ rtrim(rtrim(number_format($t['rate'],2),'0'),'.') }}<small>/hr</small>@endif</span>
        </div>
      </a>
      @endforeach
    </div>
  </div>
</section>
@endif

{{-- ============ FEATURES ============ --}}
<section class="sec" id="features" style="padding-top:0">
  <div class="wrap">
    <div class="sec-head reveal">
      <div class="eyebrow">Features</div>
      <h2>Everything a tutoring platform should have.</h2>
    </div>
    <div class="bento">
      <div class="ft big reveal" data-spotlight>
        <div class="ft-icon"><i class="bi bi-diagram-3"></i></div>
        <h3>Hybrid AI recommendation</h3>
        <p>Content-based filtering looks at subject, budget, language, rating and your quiz weak topics. Collaborative filtering learns from what similar students booked and liked.</p>
        <code>match = 0.6 × content + 0.4 × collaborative</code>
      </div>
      <div class="ft reveal" data-spotlight>
        <div class="ft-icon"><i class="bi bi-chat-dots"></i></div>
        <h3>AI chatbot</h3>
        <p>Ask in English, Urdu or Roman Urdu. It knows your bookings, payments and quiz results.</p>
      </div>
      <div class="ft reveal" data-spotlight>
        <div class="ft-icon"><i class="bi bi-graph-up-arrow"></i></div>
        <h3>Quiz analysis</h3>
        <p>See your score, weak topics and the tutors who can fix them.</p>
      </div>
      <div class="ft reveal" data-spotlight>
        <div class="ft-icon"><i class="bi bi-compass"></i></div>
        <h3>Field guidance</h3>
        <p>Not sure what to study? Get a ranked list of fields from your profile.</p>
      </div>
      <div class="ft reveal" data-spotlight>
        <div class="ft-icon"><i class="bi bi-camera-video"></i></div>
        <h3>Live classes</h3>
        <p>HD video, in-class chat and screen sharing. Nothing to install.</p>
      </div>
    </div>
  </div>
</section>

{{-- ============ REVIEWS ============ --}}
@if(!empty($reviews))
<section class="sec" style="padding-top:0">
  <div class="wrap">
    <div class="sec-head reveal">
      <div class="eyebrow">Reviews</div>
      <h2>Straight from our learners.</h2>
    </div>
    <div class="grid3">
      @foreach($reviews as $r)
        <figure class="rv reveal">
          <div class="stars">{{ str_repeat('★', $r['rating']) }}</div>
          <p>“{{ $r['text'] }}”</p>
          <b>{{ $r['student'] }}</b>
          <small>on {{ $r['tutor'] }}</small>
        </figure>
      @endforeach
    </div>
  </div>
</section>
@endif

{{-- ============ FAQ ============ --}}
<section class="sec" id="faq" style="padding-top:0">
  <div class="wrap">
    <div class="sec-head reveal" style="margin-left:auto;margin-right:auto;text-align:center">
      <div class="eyebrow">FAQ</div>
      <h2>Good questions.</h2>
    </div>
    <div class="faq reveal">
      <details><summary>How are tutors verified?</summary><p>Every tutor uploads qualification documents and ID. An admin reviews them, and the profile stays inactive until approved.</p></details>
      <details><summary>How does payment work?</summary><p>After the tutor accepts your request you pay by card through Safepay. Unpaid bookings expire automatically after the payment window.</p></details>
      <details><summary>Can I use it in Urdu?</summary><p>Yes. The chatbot understands English, Urdu script and Roman Urdu, and replies in the language you write in.</p></details>
      <details><summary>What if I have a problem with a class?</summary><p>File a complaint from My Sessions. The admin investigates and can resolve it or suspend accounts.</p></details>
    </div>
  </div>
</section>

{{-- ============ CTA ============ --}}
<section class="sec" style="padding-top:0">
  <div class="wrap">
    <div class="cta reveal">
      <h2>Ready to learn <span class="serif" style="color:var(--violet-2)">smarter?</span></h2>
      <p>Join as a student to get matched, or as a tutor to reach learners who need exactly what you teach.</p>
      <div class="cta-row">
        <a href="{{ $login }}" class="btn btn-primary"><i class="bi bi-mortarboard"></i>I'm a student</a>
        <a href="{{ $login }}" class="btn btn-ghost"><i class="bi bi-easel"></i>I'm a tutor</a>
      </div>
    </div>
  </div>
</section>

</main>

{{-- ============ FOOTER ============ --}}
<footer>
  <div class="wrap">
    <div class="footer-top">
      <div class="footer-brand">
        <a href="#top" class="logo">
          <span class="logo-mark"><i class="bi bi-stars"></i></span>
          MentorAI
        </a>
        <p>AI-powered tutor matching for students who want to learn smarter, not harder.</p>
      </div>
      <div class="footer-cols">
        <div class="fcol">
          <h4>Product</h4>
          <a href="#how">How it works</a>
          <a href="#features">Features</a>
          <a href="#tutors">Tutors</a>
        </div>
        <div class="fcol">
          <h4>Learn</h4>
          <a href="#faq">FAQ</a>
          <a href="{{ $login }}">Log in</a>
          <a href="{{ $login }}">Get started</a>
        </div>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© {{ date('Y') }} MentorAI · COMSATS University Islamabad, Wah Campus</span>
      <span>Built with care by students, for students.</span>
    </div>
  </div>
</footer>

<script>
(function () {
  'use strict';
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* --- Scroll progress --- */
  var bar = document.getElementById('scrollProgress');
  if (bar) {
    var updateBar = function () {
      var h = document.documentElement;
      var max = h.scrollHeight - h.clientHeight;
      var p = max > 0 ? (h.scrollTop || document.body.scrollTop) / max : 0;
      bar.style.transform = 'scaleX(' + p + ')';
    };
    window.addEventListener('scroll', updateBar, { passive: true });
    window.addEventListener('resize', updateBar);
    updateBar();
  }

  /* --- Nav --- */
  var nav = document.getElementById('nav');
  if (nav) {
    var onScroll = function () { nav.classList.toggle('scrolled', window.scrollY > 12); };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  /* --- Mobile menu --- */
  var burger = document.getElementById('burger');
  var menu = document.getElementById('links');
  function closeMenu() {
    if (!menu) return;
    menu.classList.remove('open');
    if (burger) {
      burger.setAttribute('aria-expanded', 'false');
      var ic = burger.querySelector('i');
      if (ic) ic.className = 'bi bi-list';
    }
  }
  if (burger && menu) {
    burger.addEventListener('click', function () {
      var open = menu.classList.toggle('open');
      burger.setAttribute('aria-expanded', open ? 'true' : 'false');
      var ic = burger.querySelector('i');
      if (ic) ic.className = open ? 'bi bi-x-lg' : 'bi bi-list';
    });
    menu.addEventListener('click', function (e) { if (e.target.tagName === 'A') closeMenu(); });
    document.addEventListener('click', function (e) {
      if (!menu.classList.contains('open')) return;
      if (menu.contains(e.target) || burger.contains(e.target)) return;
      closeMenu();
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeMenu(); });
  }

  /* --- Scroll reveal --- */
  var reveals = document.querySelectorAll('.reveal');
  if (reveals.length && !reduce && 'IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
      });
    }, { threshold: 0.08, rootMargin: '0px 0px -60px 0px' });
    reveals.forEach(function (el) { io.observe(el); });
  } else {
    reveals.forEach(function (el) { el.classList.add('in'); });
  }

  /* --- Animated counters --- */
  var counters = document.querySelectorAll('[data-count]');
  if (counters.length && !reduce && 'IntersectionObserver' in window) {
    var formatNum = function (n) {
      return n >= 1000 ? (n / 1000).toFixed(1).replace(/\.0$/, '') + 'k' : String(n);
    };
    var animateCount = function (el) {
      var target = parseFloat(el.getAttribute('data-count')) || 0;
      if (target === 0) { el.textContent = '0'; return; }
      var start = performance.now();
      var dur = 1400;
      var tick = function (now) {
        var t = Math.min(1, (now - start) / dur);
        var eased = 1 - Math.pow(1 - t, 3);
        var val = target * eased;
        el.textContent = formatNum(Math.round(val));
        if (t < 1) requestAnimationFrame(tick);
        else el.textContent = formatNum(Math.round(target));
      };
      requestAnimationFrame(tick);
    };
    var cio = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { animateCount(en.target); cio.unobserve(en.target); }
      });
    }, { threshold: 0.4 });
    counters.forEach(function (el) { cio.observe(el); });
  }

  /* --- Spotlight hover on cards --- */
  var spotEls = document.querySelectorAll('[data-spotlight]');
  if (spotEls.length && !reduce && window.matchMedia('(hover:hover)').matches) {
    spotEls.forEach(function (el) {
      el.addEventListener('mousemove', function (e) {
        var r = el.getBoundingClientRect();
        var x = ((e.clientX - r.left) / r.width) * 100;
        var y = ((e.clientY - r.top) / r.height) * 100;
        el.style.setProperty('--mx', x + '%');
        el.style.setProperty('--my', y + '%');
      });
      el.addEventListener('mouseleave', function () {
        el.style.removeProperty('--mx');
        el.style.removeProperty('--my');
      });
    });
  }

  /* --- Magnetic buttons --- */
  if (!reduce && window.matchMedia('(hover:hover)').matches) {
    document.querySelectorAll('.nav-cta .btn, .cta-row .btn').forEach(function (btn) {
      btn.addEventListener('mousemove', function (e) {
        var r = btn.getBoundingClientRect();
        var x = e.clientX - r.left - r.width / 2;
        var y = e.clientY - r.top - r.height / 2;
        btn.style.setProperty('--mx', (x * 0.15) + 'px');
        btn.style.setProperty('--my', (y * 0.15) + 'px');
      });
      btn.addEventListener('mouseleave', function () {
        btn.style.setProperty('--mx', '0px');
        btn.style.setProperty('--my', '0px');
      });
    });
  }

  /* --- ⌘K / Ctrl+K focus search --- */
  var searchSelect = document.querySelector('.search select');
  if (searchSelect) {
    document.addEventListener('keydown', function (e) {
      if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        searchSelect.focus();
        var search = searchSelect.closest('.search');
        if (search) search.classList.add('pulse');
        setTimeout(function () { if (search) search.classList.remove('pulse'); }, 900);
      }
    });
  }

  /* --- Reduced motion: kill orbit/aurora animations --- */
  if (reduce) {
    document.querySelectorAll('.aurora,.aurora-2,.aurora-3,.orbit,.orbit-2,.cta::before').forEach(function (el) {
      el.style.animation = 'none';
    });
  }
})();
</script>
</body>
</html>