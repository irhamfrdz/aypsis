<style>
    .umkm-page { --umkm-accent: #047857; --umkm-line: #e5e9ef; max-width: 1600px; margin: 0 auto; padding: 28px 24px 40px; color: #334155; }
    .umkm-page *, .umkm-page *::before, .umkm-page *::after { box-sizing: border-box; }
    .umkm-breadcrumb { display: flex; gap: 10px; align-items: center; margin-bottom: 20px; font-size: 12px; color: #94a3b8; }
    .umkm-breadcrumb span:last-child { color: #475569; }
    .umkm-header, .umkm-section-head, .umkm-actions, .umkm-search { display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
    .umkm-header { margin-bottom: 24px; }
    .umkm-header h1 { margin: 0; font-size: 25px; font-weight: 700; letter-spacing: -.6px; color: #0f172a; }
    .umkm-subtitle { margin: 5px 0 0; font-size: 13px; line-height: 1.6; color: #64748b; }
    .umkm-card { margin-bottom: 20px; border: 1px solid var(--umkm-line); border-radius: 12px; background: #fff; box-shadow: 0 2px 5px #0f172a03; overflow: hidden; }
    .umkm-section-head { padding: 20px 22px; }
    .umkm-heading { display: flex; align-items: flex-start; gap: 12px; }
    .umkm-step { display: inline-flex; flex: 0 0 30px; width: 30px; height: 30px; align-items: center; justify-content: center; border: 1px solid #dce5e1; border-radius: 8px; font-size: 11px; font-weight: 700; color: var(--umkm-accent); background: #f1faf6; }
    .umkm-heading h2, .umkm-heading h3 { margin: 0; color: #0f172a; font-size: 15px; font-weight: 650; }
    .umkm-heading p { margin: 4px 0 0; color: #64748b; font-size: 12px; line-height: 1.6; }
    .umkm-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 10px 16px; border: 1px solid var(--umkm-line); border-radius: 8px; background: #fff; color: #475569; font-size: 13px; font-weight: 600; line-height: 1.4; text-decoration: none; cursor: pointer; transition: background .15s, border-color .15s; }
    .umkm-btn:hover { background: #f8fafc; border-color: #cbd5e1; }
    .umkm-btn-primary { color: #fff; background: var(--umkm-accent); border-color: var(--umkm-accent); }
    .umkm-btn-primary:hover { background: #065f46; border-color: #065f46; }
    .umkm-page :is(button, a, input, select, summary):focus-visible { outline: 2px solid #059669; outline-offset: 3px; }
    .umkm-periods { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; padding: 0 22px 22px; }
    .umkm-period { min-width: 0; padding: 14px; border: 1px solid var(--umkm-line); border-radius: 9px; background: #fbfcfd; }
    .umkm-period-title { color: #1e293b; font-size: 13px; font-weight: 650; }
    .umkm-period-note { margin: 3px 0 14px; font-size: 11px; color: #64748b; }
    .umkm-date-pair { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
    .umkm-field label { display: block; margin-bottom: 5px; font-size: 11px; color: #64748b; }
    .umkm-page .umkm-date, .umkm-page .umkm-search-input { width: 100%; min-width: 0; padding: 9px 10px; border: 1px solid #dbe1e8; border-radius: 7px; background: #fff; color: #334155; font-size: 12px; line-height: 1.5; box-shadow: none; }
    .umkm-search { justify-content: flex-start; padding: 0 22px 18px; }
    .umkm-search-field { flex: 1 1 260px; max-width: 460px; }
    .umkm-search-field label { display: block; margin-bottom: 5px; color: #64748b; font-size: 11px; }
    .umkm-search .umkm-btn { align-self: flex-end; }
    .umkm-count { font-size: 12px; color: #64748b; }
    .umkm-selection { padding: 10px 22px; border-top: 1px solid var(--umkm-line); border-bottom: 1px solid var(--umkm-line); background: #f8fafc; color: #64748b; font-size: 12px; }
    .umkm-selection strong { color: #0f172a; font-weight: 650; }
    .umkm-table-wrap { overflow: auto; }
    #umkm-results .umkm-table-wrap { max-height: 340px; }
    #umkm-results .umkm-table > thead > tr > th { position: sticky; top: 0; z-index: 1; }
    .umkm-table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 12px; }
    .umkm-table > thead > tr > th { padding: 13px 16px; border-bottom: 1px solid var(--umkm-line); background: #f8fafc; color: #64748b; font-size: 11px; font-weight: 650; text-align: left; white-space: nowrap; }
    .umkm-table > tbody > tr > td, .umkm-table > tfoot > tr > td { padding: 15px 16px; border-bottom: 1px solid #eef1f5; vertical-align: top; }
    .umkm-table > tbody > tr:hover > td { background-color: #fafcfb; }
    .umkm-table .umkm-name { min-width: 170px; color: #0f172a; font-weight: 600; }
    .umkm-table .umkm-muted { color: #94a3b8; }
    .umkm-table input[type=checkbox], .umkm-detail input[type=checkbox] { width: 14px; height: 14px; border: 1px solid #cbd5e1; border-radius: 4px; color: var(--umkm-accent); accent-color: var(--umkm-accent); cursor: pointer; }
    .umkm-pagination { padding: 16px 22px; }
    .umkm-actions { padding: 18px 22px; border-top: 1px solid var(--umkm-line); }
    .umkm-status { font-size: 12px; color: #64748b; line-height: 1.6; }
    .umkm-status:empty { display: none; }
    .umkm-search-status { margin: 0 22px 12px; }
    .umkm-summary { display: grid; grid-template-columns: 2fr repeat(3, 1fr); border-top: 1px solid var(--umkm-line); border-bottom: 1px solid var(--umkm-line); background: #fbfcfd; }
    .umkm-summary-item { min-width: 0; padding: 18px 22px; }
    .umkm-summary-item + .umkm-summary-item { border-left: 1px solid var(--umkm-line); }
    .umkm-summary-label { color: #64748b; font-size: 11px; }
    .umkm-summary-value { margin-top: 6px; font-size: 21px; color: #0f172a; font-weight: 650; font-variant-numeric: tabular-nums; letter-spacing: -.4px; }
    .umkm-summary-main { background: #f0f9f5; }
    .umkm-summary-main .umkm-summary-value { color: #047857; }
    .umkm-result-periods { display: flex; gap: 8px 18px; flex-wrap: wrap; padding: 16px 22px; color: #64748b; font-size: 11px; }
    .umkm-result-periods strong { margin-right: 5px; color: #475569; font-weight: 600; }
    .umkm-method { padding: 0 22px 16px; color: #64748b; font-size: 12px; }
    .umkm-method > summary { width: fit-content; cursor: pointer; color: #475569; }
    .umkm-method p { max-width: 1000px; margin: 10px 0 0; font-size: 12px; line-height: 1.8; }
    .umkm-results-wrap { max-height: 650px; border-top: 1px solid var(--umkm-line); }
    .umkm-results-table { min-width: 1320px; font-variant-numeric: tabular-nums; }
    .umkm-results-table > thead > tr > th { position: sticky; top: 0; z-index: 3; text-align: right; }
    .umkm-results-table > tbody > tr > td, .umkm-results-table > tfoot > tr > td { text-align: right; white-space: nowrap; }
    .umkm-results-table > :is(thead, tbody, tfoot) > tr > :nth-child(-n+2) { text-align: left; }
    .umkm-results-table > tbody > tr > td:first-child { color: #94a3b8; }
    .umkm-results-table > tbody > tr > td:last-child { background: #f5fbf8; font-weight: 650; color: #065f46; border-left: 1px solid #e1eee7; }
    .umkm-results-table > tfoot > tr > td { background: #f1f5f9; color: #0f172a; font-weight: 650; border-top: 1px solid #dce3eb; border-bottom: 0; }
    .umkm-results-table > tfoot > tr > td:last-child { color: #047857; }
    .umkm-badge { display: inline-flex; margin-top: 7px; padding: 3px 7px; border-radius: 5px; background: #fff7ed; color: #9a5411; font-size: 10px; font-weight: 500; }
    .umkm-detail { margin-top: 8px; font-weight: 400; text-align: left; }
    .umkm-detail > summary { display: flex; align-items: center; gap: 6px; width: fit-content; margin-left: auto; list-style: none; color: #64748b; font-size: 11px; cursor: pointer; }
    .umkm-detail > summary::-webkit-details-marker { display: none; }
    .umkm-detail > summary::before { content: '›'; font-size: 15px; line-height: 12px; transition: transform .15s; }
    .umkm-detail[open] > summary { color: #047857; }
    .umkm-detail[open] > summary::before { transform: rotate(90deg); }
    .umkm-detail-panel { width: 320px; max-height: 280px; margin-top: 10px; padding: 0 10px; overflow: auto; border: 1px solid var(--umkm-line); border-radius: 8px; background: #fff; }
    .umkm-detail-table { width: 100%; table-layout: fixed; border-collapse: collapse; font-size: 11px; color: #475569; font-variant-numeric: tabular-nums; white-space: normal; }
    .umkm-detail-table th { position: sticky; top: 0; z-index: 1; padding: 10px 0; border-bottom: 1px solid var(--umkm-line); background: #fff; color: #94a3b8; font-size: 10px; font-weight: 500; text-align: left; }
    .umkm-detail-table th:last-child { width: 46%; text-align: right; }
    .umkm-detail-table td { padding: 11px 0; border-bottom: 1px solid #f1f5f9; vertical-align: top; text-align: left; }
    .umkm-detail-table td:first-child { padding-right: 12px; }
    .umkm-detail-table td:last-child { text-align: right; }
    .umkm-detail-amount { display: block; white-space: nowrap; font-weight: 600; }
    .umkm-detail-table tr:last-child td { border-bottom: 0; }
    .umkm-date-toggle { display: flex; gap: 7px; align-items: center; cursor: pointer; }
    .umkm-page .umkm-ob-date-choice { display: block; width: 100%; min-width: 0; max-width: 146px; margin-top: 8px; padding: 5px 24px 5px 7px; border: 1px solid #e2e8f0; border-radius: 5px; background-color: #f8fafc; color: #475569; font-size: 10px; line-height: 1.5; }
    .umkm-source { display: block; margin-top: 5px; color: #94a3b8; font-size: 10px; overflow-wrap: anywhere; }
    .umkm-source-warehouse { color: #b45309; }
    .umkm-excluded { color: #a1aab8; }
    .umkm-excluded .umkm-detail-amount { text-decoration: line-through; }
    .umkm-excluded-note { display: block; margin-top: 4px; color: #94a3b8; font-size: 10px; }
    .umkm-empty { padding: 64px 24px; text-align: center; }
    .umkm-empty-icon { display: inline-flex; align-items: center; justify-content: center; width: 52px; height: 52px; margin-bottom: 16px; border-radius: 14px; background: #f0f9f5; color: #047857; font-size: 22px; }
    .umkm-empty h2 { font-size: 16px; font-weight: 650; color: #334155; }
    .umkm-empty p { max-width: 460px; margin: 8px auto 0; font-size: 13px; line-height: 1.8; color: #64748b; }
    @media (max-width: 1600px) { .umkm-periods { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 640px) {
        .umkm-page { padding: 20px 12px; }
        .umkm-header h1 { font-size: 22px; }
        .umkm-section-head, .umkm-actions { padding: 16px; }
        .umkm-periods { grid-template-columns: 1fr; padding: 0 16px 16px; }
        .umkm-search { padding: 0 16px 16px; gap: 8px; }
        .umkm-search-field { flex-basis: 100%; max-width: none; }
        .umkm-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .umkm-summary-main { grid-column: 1 / -1; }
        .umkm-summary-item { padding: 15px 16px; }
        .umkm-summary-item + .umkm-summary-item { border-top: 1px solid var(--umkm-line); }
        .umkm-summary-value { font-size: 19px; }
    }
</style>
