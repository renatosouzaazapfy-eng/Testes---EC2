
<?php require_once __DIR__ . '/teste.php'; ?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#101828">
    <title>Clima agora</title>
    <style>
        :root {
            color-scheme: dark;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: #101828;
            color: #f8fafc;
            font-synthesis: none;
        }

        * { box-sizing: border-box; }

        body {
            min-height: 100vh;
            margin: 0;
            padding: 48px 20px;
            background:
                radial-gradient(ellipse at 15% 10%, rgba(56, 189, 248, .14), transparent 35%),
                radial-gradient(ellipse at 90% 80%, rgba(129, 140, 248, .12), transparent 35%),
                #101828;
        }

        main { width: min(100%, 820px); margin: 0 auto; }
        .eyebrow { color: #7dd3fc; font-size: .78rem; font-weight: 700; letter-spacing: .16em; text-transform: uppercase; }
        h1 { margin: 10px 0 8px; font-size: clamp(2rem, 6vw, 3.2rem); letter-spacing: -.05em; }
        .intro { margin: 0; color: #aab7c8; }

        form {
            display: flex;
            gap: 10px;
            margin: 30px 0 24px;
            padding: 8px;
            border: 1px solid #344054;
            border-radius: 16px;
            background: rgba(16, 24, 40, .78);
        }

        input {
            flex: 1;
            min-width: 0;
            padding: 12px 14px;
            border: 0;
            outline: 0;
            background: transparent;
            color: #f8fafc;
            font: inherit;
        }

        input::placeholder { color: #8492a6; }
        button {
            padding: 12px 20px;
            border: 0;
            border-radius: 10px;
            background: #38bdf8;
            color: #082f49;
            cursor: pointer;
            font: inherit;
            font-weight: 750;
        }

        button:hover { background: #7dd3fc; }
        .panel { border: 1px solid #344054; border-radius: 20px; background: rgba(25, 36, 56, .86); }
        .error { padding: 16px 18px; border-color: #7f1d1d; background: rgba(127, 29, 29, .2); color: #fecaca; }
        .empty { padding: 36px 24px; color: #aab7c8; text-align: center; }
        .weather { padding: clamp(22px, 5vw, 36px); }
        .location { margin: 0; font-size: 1.2rem; }
        .location span { color: #aab7c8; font-size: .95rem; font-weight: 400; }
        .current { display: flex; align-items: center; gap: 20px; padding: 24px 0 28px; }
        .weather-icon { font-size: 4rem; line-height: 1; }
        .temperature { font-size: clamp(3.5rem, 12vw, 5rem); font-weight: 650; letter-spacing: -.08em; line-height: 1; }
        .temperature sup { margin-left: 3px; font-size: .38em; vertical-align: top; }
        .condition { margin: 9px 0 0; color: #aab7c8; }
        .section-title { margin: 0 0 14px; color: #aab7c8; font-size: .78rem; letter-spacing: .12em; text-transform: uppercase; }
        .details { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; }
        .detail, .forecast-day { padding: 16px; border-radius: 14px; background: rgba(255, 255, 255, .045); }
        .detail-label { display: block; margin-bottom: 8px; color: #aab7c8; font-size: .8rem; }
        .detail-value { font-size: 1.05rem; font-weight: 650; }
        .forecast { margin-top: 28px; }
        .forecast-list { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
        .forecast-day { text-align: center; }
        .forecast-date { color: #aab7c8; font-size: .83rem; }
        .forecast-icon { margin: 10px 0; font-size: 1.8rem; }
        .forecast-temps { font-weight: 650; }
        .forecast-rain { margin-top: 7px; color: #7dd3fc; font-size: .82rem; }
        .ai-analysis { margin-top: 24px; padding: 20px; border: 1px solid rgba(125, 211, 252, .32); border-radius: 16px; background: linear-gradient(135deg, rgba(56, 189, 248, .12), rgba(129, 140, 248, .09)); }
        .ai-analysis h3 { margin: 0 0 10px; color: #bae6fd; font-size: 1rem; }
        .ai-analysis p { margin: 0; line-height: 1.65; }
        .ai-analysis .ai-unavailable { color: #aab7c8; }
        footer { margin-top: 18px; color: #718096; font-size: .78rem; text-align: center; }

        @media (max-width: 600px) {
            body { padding: 34px 16px; }
            form { gap: 4px; }
            button { padding-inline: 14px; }
            .details { grid-template-columns: repeat(2, 1fr); }
            .forecast-list { grid-template-columns: 1fr; }
            .forecast-day { display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; gap: 10px; text-align: left; }
            .forecast-icon { margin: 0; }
            .forecast-rain { grid-column: 1 / -1; margin-top: 0; }
        }
    </style>
</head>
<body>
<main>
    <header>
        <div class="eyebrow">WeatherCLI · Open-Meteo</div>
        <h1>Clima agora</h1>
        <p class="intro">Consulte as condições atuais e a previsão para os próximos dias.</p>
    </header>

    <form method="get">
        <input
            type="search"
            name="cidade"
            placeholder="Digite uma cidade, ex.: Belo Horizonte"
            value="<?= escapar($cidade) ?>"
            aria-label="Nome da cidade"
            required
        >
        <button type="submit">Buscar</button>
    </form>

    <?php if ($erro !== null): ?>
        <div class="panel error" role="alert"><?= escapar($erro) ?></div>
    <?php elseif ($dados === null): ?>
        <div class="panel empty">Digite o nome de uma cidade para ver a previsão do tempo.</div>
    <?php else: ?>
        <?php $tempoAtual = descreverTempo((int) $dados['codigo_tempo']); ?>
        <section class="panel weather" aria-label="Condições meteorológicas">
            <h2 class="location">
                <?= escapar($dados['cidade']) ?>
                <span><?= escapar($dados['regiao']) ?>, <?= escapar($dados['pais']) ?></span>
            </h2>

            <div class="current">
                <div class="weather-icon" aria-hidden="true"><?= $tempoAtual[1] ?></div>
                <div>
                    <div class="temperature"><?= number_format((float) $dados['temperatura'], 0) ?><sup>°C</sup></div>
                    <p class="condition"><?= escapar($tempoAtual[0]) ?></p>
                </div>
            </div>

            <h3 class="section-title">Agora</h3>
            <div class="details">
                <div class="detail">
                    <span class="detail-label">Sensação térmica</span>
                    <span class="detail-value"><?= number_format((float) $dados['sensacao'], 1) ?> °C</span>
                </div>
                <div class="detail">
                    <span class="detail-label">Umidade</span>
                    <span class="detail-value"><?= number_format((float) $dados['umidade'], 0) ?>%</span>
                </div>
                <div class="detail">
                    <span class="detail-label">Vento</span>
                    <span class="detail-value"><?= number_format((float) $dados['vento'], 1) ?> km/h</span>
                </div>
                <div class="detail">
                    <span class="detail-label">Precipitação atual</span>
                    <span class="detail-value"><?= number_format((float) $dados['precipitacao'], 1) ?> mm</span>
                </div>
            </div>

            <section class="ai-analysis" aria-labelledby="ai-analysis-title">
                <h3 id="ai-analysis-title">Análise inteligente com IA</h3>
                <?php if ($analiseIA !== null): ?>
                    <p><?= nl2br(escapar($analiseIA)) ?></p>
                <?php else: ?>
                    <p class="ai-unavailable">A análise com IA não está disponível no momento. A previsão do tempo continua normal.</p>
                <?php endif; ?>
            </section>

            <div class="forecast">
                <h3 class="section-title">Previsão para 3 dias</h3>
                <div class="forecast-list">
                    <?php foreach ($dados['previsao'] as $indice => $dia): ?>
                        <?php $tempoDia = descreverTempo((int) $dia['codigo_tempo']); ?>
                        <article class="forecast-day">
                            <div class="forecast-date">
                                <?= $indice === 0 ? 'Hoje' : escapar(substr($dia['data'], 8, 2) . '/' . substr($dia['data'], 5, 2)) ?>
                            </div>
                            <div class="forecast-icon" aria-hidden="true"><?= $tempoDia[1] ?></div>
                            <div class="forecast-temps">
                                <?= number_format((float) $dia['maxima'], 0) ?>° /
                                <?= number_format((float) $dia['minima'], 0) ?>°
                            </div>
                            <div class="forecast-rain">Chuva: <?= number_format((float) $dia['chance_chuva'], 0) ?>%</div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <footer>Dados meteorológicos fornecidos por Open-Meteo.</footer>
</main>
</body>
</html>