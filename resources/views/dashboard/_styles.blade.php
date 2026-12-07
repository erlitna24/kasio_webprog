{{-- CSS khusus Beranda dan Arus Kas (prefix kas-). Dipakai bersama oleh dashboard/index dan cashflow/index. --}}
<style>
    :root {
        --kas-teal: #106070;
        --kas-bg: #F7F8FA;
        --kas-surface: #FFFFFF;
        --kas-text: #171717;
        --kas-muted: #737373;
        --kas-primary-btn: #111111;
        --kas-danger: #B42318;
        --kas-danger-bg: #FDE4E1;
        --kas-warn: #8A5A00;
        --kas-warn-bg: #FBEFC9;
        --kas-ok: #1E7A46;
        --kas-ok-bg: #E4F3EA;
        --kas-neutral-bg: #EDEDED;
    }

    .kas-page { color: var(--kas-text); }
    .kas-page h1, .kas-page h2, .kas-page h3 { color: var(--kas-text); }
    .kas-muted { color: var(--kas-muted); }

    .kas-card {
        background: var(--kas-surface);
        border-radius: 12px;
        padding: 1.25rem;
        height: 100%;
        box-shadow: 0 1px 2px rgba(0, 0, 0, .05);
    }
    .kas-card__title { font-size: 1.05rem; font-weight: 600; margin: 0; }

    .kas-btn {
        display: inline-flex; align-items: center; justify-content: center;
        min-height: 44px; padding: .5rem 1rem; border-radius: 8px; border: 0;
        font-weight: 500; text-decoration: none; cursor: pointer;
    }
    .kas-btn--primary { background: var(--kas-primary-btn); color: #fff; }
    .kas-btn--primary:hover { color: #fff; opacity: .9; }
    .kas-btn--secondary { background: #EFEFED; color: var(--kas-text); }
    .kas-btn--secondary:hover { color: var(--kas-text); background: #E4E4E2; }
    .kas-btn--sm { min-height: 40px; padding: .35rem .85rem; font-size: .9rem; }

    /* Kartu utama teal */
    .kas-hero {
        background: var(--kas-teal); color: #fff; border-radius: 12px;
        padding: 1.5rem; height: 100%;
    }
    .kas-hero label, .kas-hero__label { color: rgba(255, 255, 255, .8); font-size: .9rem; }
    .kas-hero__amount { font-size: clamp(1.9rem, 6vw, 2.9rem); font-weight: 400; line-height: 1.15; overflow-wrap: anywhere; }
    .kas-hero__flows { display: flex; flex-wrap: wrap; gap: .5rem 1.5rem; font-size: .95rem; }
    .kas-hero__in { color: #9FF0D0; }
    .kas-hero__out { color: #FFD3CC; }
    .kas-hero .form-select {
        display: inline-block; width: auto; max-width: 100%;
        background-color: rgba(255, 255, 255, .12); color: #fff; border-color: rgba(255, 255, 255, .35);
    }
    .kas-hero .form-select option { color: #171717; }

    /* Badge status: selalu berisi teks + ikon */
    .kas-badge {
        display: inline-flex; align-items: center; gap: .35rem;
        padding: .2rem .65rem; border-radius: 999px; font-size: .85rem; font-weight: 600;
    }
    .kas-badge--safe { background: var(--kas-ok-bg); color: var(--kas-ok); }
    .kas-badge--warning { background: var(--kas-warn-bg); color: var(--kas-warn); }
    .kas-badge--critical, .kas-badge--danger { background: var(--kas-danger-bg); color: var(--kas-danger); }
    .kas-badge--neutral { background: var(--kas-neutral-bg); color: var(--kas-muted); }

    /* Skala status */
    .kas-scale { position: relative; display: flex; gap: 4px; margin: 1.25rem 0 .4rem; }
    .kas-scale__seg { flex: 1; height: 6px; border-radius: 3px; }
    .kas-scale__seg--critical { background: #F2B8B2; }
    .kas-scale__seg--warning { background: #EAD9A0; }
    .kas-scale__seg--safe { background: #B5DBC4; }
    .kas-scale__marker {
        position: absolute; top: -4px; width: 14px; height: 14px; margin-left: -7px;
        border-radius: 50%; background: var(--kas-text); border: 2px solid #fff;
    }
    .kas-scale__labels { display: flex; justify-content: space-between; font-size: .8rem; color: var(--kas-muted); gap: .5rem; }

    /* Peringatan */
    .kas-alert {
        display: flex; align-items: center; gap: .75rem; padding: .65rem 0;
        border-top: 1px solid #EFEFEF;
    }
    .kas-alert:first-child { border-top: 0; }
    .kas-alert__icon {
        flex: none; width: 36px; height: 36px; border-radius: 8px;
        display: flex; align-items: center; justify-content: center; font-weight: 700;
    }
    .kas-alert__icon--danger { background: var(--kas-danger-bg); color: var(--kas-danger); }
    .kas-alert__icon--warning { background: var(--kas-warn-bg); color: var(--kas-warn); }
    .kas-alert__body { flex: 1; min-width: 0; }
    .kas-alert__title { font-weight: 500; overflow-wrap: anywhere; }
    .kas-count {
        background: #E5594B; color: #fff; border-radius: 6px; padding: 0 .5rem;
        font-size: .85rem; font-weight: 600; min-width: 24px; text-align: center;
    }

    /* Kartu kategori & daftar */
    .kas-cat-card { background: var(--kas-surface); border-radius: 12px; padding: 1rem; height: 100%; box-shadow: 0 1px 2px rgba(0,0,0,.05); }
    .kas-cat-card__amount { font-size: 1.15rem; font-weight: 600; overflow-wrap: anywhere; }
    .kas-dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; flex: none; }

    .kas-row { display: flex; align-items: center; gap: .75rem; padding: .75rem 0; border-top: 1px solid #EFEFEF; text-decoration: none; color: inherit; }
    .kas-row:first-of-type { border-top: 0; }
    .kas-row:hover { color: inherit; background: #FAFAFA; }
    .kas-row__main { flex: 1; min-width: 0; }
    .kas-row__title { font-weight: 500; overflow-wrap: anywhere; }
    .kas-row__amount { text-align: right; font-weight: 500; white-space: nowrap; }
    .kas-in { color: var(--kas-ok); }
    .kas-out { color: var(--kas-text); }

    .kas-empty { text-align: center; color: var(--kas-muted); padding: 1.5rem 1rem; }

    /* Arus Kas */
    .kas-period-tabs { display: inline-flex; flex-wrap: wrap; gap: 2px; background: #EDEDED; padding: 4px; border-radius: 10px; }
    .kas-period-tabs a { padding: .5rem .9rem; border-radius: 8px; color: var(--kas-muted); text-decoration: none; min-height: 40px; display: inline-flex; align-items: center; }
    .kas-period-tabs a.is-active { background: #fff; color: var(--kas-text); font-weight: 500; box-shadow: 0 1px 2px rgba(0,0,0,.08); }

    .kas-summary { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; }
    .kas-summary__label { color: rgba(255,255,255,.75); font-size: .85rem; }
    .kas-summary__value { font-size: clamp(1.1rem, 2.6vw, 1.6rem); overflow-wrap: anywhere; }
    .kas-summary__sub { color: rgba(255,255,255,.7); font-size: .8rem; }
    @media (max-width: 767.98px) { .kas-summary { grid-template-columns: repeat(2, 1fr); } }

    .kas-donut { max-width: 260px; margin: 0 auto; position: relative; }
    .kas-donut svg { width: 100%; height: auto; display: block; }
    .kas-donut__center {
        position: absolute; inset: 0; display: flex; flex-direction: column;
        align-items: center; justify-content: center; text-align: center; padding: 0 22%;
    }
    .kas-donut__total { font-size: clamp(1rem, 3.4vw, 1.25rem); overflow-wrap: anywhere; }

    .kas-bars { display: flex; gap: 1rem; align-items: flex-end; height: 200px; }
    .kas-bars__group { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; height: 100%; min-width: 0; }
    .kas-bars__pair { display: flex; align-items: flex-end; gap: 6px; height: 100%; width: 100%; justify-content: center; }
    .kas-bars__bar { width: min(34px, 40%); border-radius: 6px 6px 0 0; min-height: 2px; }
    .kas-bars__bar--in { background: var(--kas-teal); }
    .kas-bars__bar--out { background: #C9C9C7; }
    .kas-bars__col { display: flex; flex-direction: column; align-items: center; justify-content: flex-end; height: 100%; }
    .kas-bars__val { font-size: .72rem; color: var(--kas-muted); white-space: nowrap; }
    .kas-legend { display: inline-flex; gap: 1rem; font-size: .85rem; color: var(--kas-muted); }

    /* Angka panjang (Rp999.999.999.999) tidak boleh memecah layout */
    .kas-page .kas-hero__amount, .kas-page .kas-summary__value { word-break: break-word; }
</style>
