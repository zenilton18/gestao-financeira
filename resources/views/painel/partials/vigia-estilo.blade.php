<style>
    .vigia { --surface:#fcfcfb; --ink:#0b0b0b; --ink-2:#52514e; --muted:#898781; --borda:rgba(11,11,11,.10);
             --bom:#006300; --critico:#d03b3b; --atencao:#b26b00; --oportunidade:#1d7a46; --info:#6b6a66;
             font-family: system-ui, -apple-system, "Segoe UI", sans-serif; }
    .vigia .bloco { background: var(--surface); border: 1px solid var(--borda); border-radius: 14px; }
    .vigia .rotulo { color: var(--ink-2); font-size: .78rem; text-transform: uppercase; letter-spacing: .04em; }
    .vigia .sub { color: var(--muted); font-size: .8rem; }
    .vigia .tabular { font-variant-numeric: tabular-nums; }
    .vigia .positivo { color: var(--bom); } .vigia .negativo { color: var(--critico); }
    .vigia .selo { display:inline-block; font-size:.72rem; font-weight:600; padding:.15rem .5rem; border-radius:999px; }
    .vigia .selo-mercadolivre { background:#fff3b0; color:#5c4a00; }
    .vigia .selo-shopee { background:#ffe1d6; color:#9a2c0b; }
    .vigia .selo-tiktok { background:#e6e6e6; color:#111; }
    .vigia .veredito { border-left: 5px solid var(--info); }
    .vigia .veredito-bom { border-left-color: var(--bom); }
    .vigia .veredito-ruim { border-left-color: var(--critico); }
    .vigia .veredito-estavel { border-left-color: #c9a227; }
    .vigia .campanha-bom { border-left: 5px solid var(--bom); }
    .vigia .campanha-ok { border-left: 5px solid #8bc34a; }
    .vigia .campanha-atencao { border-left: 5px solid var(--atencao); }
    .vigia .campanha-ruim { border-left: 5px solid var(--critico); }
    .vigia .campanha-parada { border-left: 5px solid var(--info); }
    .vigia .nota-campanha { white-space:nowrap; font-size:.8rem; font-weight:700; padding:.2rem .6rem; border-radius:999px; color:#fff; }
    .vigia .nota-bom { background:var(--bom); } .vigia .nota-ok { background:#5e9e2a; } .vigia .nota-atencao { background:var(--atencao); }
    .vigia .nota-ruim { background:var(--critico); } .vigia .nota-parada { background:var(--info); }
    .vigia .numero { font-size:1.25rem; font-weight:700; line-height:1.1; }
    .vigia .porque { padding:.15rem 0; }
    .vigia .porque-bom i { color: var(--bom); } .vigia .porque-ruim i { color: var(--critico); } .vigia .porque-info i { color: var(--info); }
    .vigia .grafico-campanha { position:relative; height:260px; }
    .vigia table.anuncios td, .vigia table.anuncios th { font-size:.8rem; padding:.3rem .5rem; }
    .vigia tr.prejuizo td { background:#fdecec; }
    .vigia .alerta { border-left: 5px solid var(--info); }
    .vigia .alerta-critico { border-left-color: var(--critico); }
    .vigia .alerta-atencao { border-left-color: var(--atencao); }
    .vigia .alerta-oportunidade { border-left-color: var(--oportunidade); }
    .vigia .alerta.visto { opacity: .55; }
    .vigia .icone-critico { color: var(--critico); } .vigia .icone-atencao { color: var(--atencao); }
    .vigia .icone-oportunidade { color: var(--oportunidade); } .vigia .icone-info { color: var(--info); }
    .vigia .bolinha { display:inline-block; width:12px; height:12px; border-radius:50%; margin-right:6px; vertical-align:-1px; }
    .vigia .cor-verde { background:#1f9d4c; } .vigia .cor-verde-claro { background:#8bc34a; } .vigia .cor-amarelo { background:#f2c200; }
    .vigia .cor-laranja { background:#f28c28; } .vigia .cor-vermelho { background:#d03b3b; } .vigia .cor-cinza { background:#aaa; }
</style>
