<?php

declare(strict_types=1);

function consultarApi(string $url): array
{
    $curl = curl_init($url);

    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
        ],
    ]);

    $resposta = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);

    if ($resposta === false) {
        $erro = curl_error($curl);
        curl_close($curl);
        throw new RuntimeException('Falha na conexão: ' . $erro);
    }

    curl_close($curl);

    if ($status < 200 || $status >= 300) {
        throw new RuntimeException("A API retornou HTTP $status");
    }

    $dados = json_decode($resposta, true);

    if (!is_array($dados)) {
        throw new RuntimeException('Resposta JSON inválida.');
    }

    return $dados;
}

function consultarClima(string $cidade): array
{
    $urlGeocoding = 'https://geocoding-api.open-meteo.com/v1/search?'
        . http_build_query([
            'name' => $cidade,
            'count' => 10,
            'language' => 'pt',
            'format' => 'json',
        ]);

    $geocoding = consultarApi($urlGeocoding);

    if (empty($geocoding['results'])) {
        throw new RuntimeException('Cidade não encontrada: ' . $cidade);
    }

    $local = $geocoding['results'][0];

    $urlClima = 'https://api.open-meteo.com/v1/forecast?'
        . http_build_query([
            'latitude' => $local['latitude'],
            'longitude' => $local['longitude'],
            'current' => implode(',', [
                'temperature_2m',
                'relative_humidity_2m',
                'apparent_temperature',
                'precipitation',
                'wind_speed_10m',
                'weather_code',
            ]),
            'daily' => implode(',', [
                'temperature_2m_max',
                'temperature_2m_min',
                'precipitation_probability_max',
                'weather_code',
            ]),
            'timezone' => 'auto',
            'wind_speed_unit' => 'kmh',
            'forecast_days' => 3,
        ]);

    $clima = consultarApi($urlClima);

    if (!isset($clima['current'], $clima['daily'])) {
        throw new RuntimeException('Dados meteorológicos incompletos.');
    }

    $atual = $clima['current'];
    $diario = $clima['daily'];
    $previsao = [];

    foreach ($diario['time'] ?? [] as $indice => $data) {
        $previsao[] = [
            'data' => $data,
            'maxima' => $diario['temperature_2m_max'][$indice] ?? 0,
            'minima' => $diario['temperature_2m_min'][$indice] ?? 0,
            'chance_chuva' => $diario['precipitation_probability_max'][$indice] ?? 0,
            'codigo_tempo' => $diario['weather_code'][$indice] ?? 0,
        ];
    }

    return [
        'cidade' => $local['name'],
        'regiao' => $local['admin1'] ?? 'Não informada',
        'pais' => $local['country'] ?? 'Não informado',
        'temperatura' => $atual['temperature_2m'] ?? 0,
        'sensacao' => $atual['apparent_temperature'] ?? 0,
        'umidade' => $atual['relative_humidity_2m'] ?? 0,
        'vento' => $atual['wind_speed_10m'] ?? 0,
        'precipitacao' => $atual['precipitation'] ?? 0,
        'codigo_tempo' => $atual['weather_code'] ?? 0,
        'previsao' => $previsao,
    ];
}

function consultarAnaliseIA(array $dados): string
{
    $url = getenv('LAMBDA_FUNCTION_URL');

    if ($url === false || trim($url) === '') {
        throw new RuntimeException('A variável LAMBDA_FUNCTION_URL não está configurada.');
    }

    $payload = [
        'city' => $dados['cidade'] ?? null,
        'country' => $dados['pais'] ?? null,
        'temperature_c' => $dados['temperatura'] ?? null,
        'feels_like_c' => $dados['sensacao'] ?? null,
        'relative_humidity_percent' => $dados['umidade'] ?? null,
        'precipitation_probability_percent' => $dados['previsao'][0]['chance_chuva'] ?? null,
        'condition' => descreverTempo((int) ($dados['codigo_tempo'] ?? -1))[0],
        'wind_speed_kmh' => $dados['vento'] ?? null,
    ];
    $payload = array_filter(
        $payload,
        static fn (mixed $valor): bool => $valor !== null && $valor !== ''
    );
    $json = json_encode($payload, JSON_THROW_ON_ERROR);

    $curl = curl_init($url);

    if ($curl === false) {
        throw new RuntimeException('Não foi possível iniciar a conexão com a Lambda.');
    }

    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $json,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Content-Type: application/json',
        ],
    ]);

    $resposta = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);

    if ($resposta === false) {
        $erro = curl_error($curl);
        curl_close($curl);
        throw new RuntimeException('Falha na conexão com a Lambda: ' . $erro);
    }

    curl_close($curl);

    if ($status < 200 || $status >= 300) {
        throw new RuntimeException("A Lambda retornou HTTP $status.");
    }

    try {
        $conteudo = json_decode($resposta, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        throw new RuntimeException('A Lambda retornou uma resposta JSON inválida.', 0, $e);
    }

    if (!is_array($conteudo)) {
        throw new RuntimeException('A resposta da Lambda não contém uma análise válida.');
    }

    $analise = $conteudo['analysis'] ?? $conteudo['analise'] ?? null;

    if (!is_string($analise) && array_key_exists('body', $conteudo)) {
        $corpo = $conteudo['body'];

        if (is_string($corpo)) {
            try {
                $corpoDecodificado = json_decode($corpo, true, 512, JSON_THROW_ON_ERROR);
                $analise = is_array($corpoDecodificado)
                    ? ($corpoDecodificado['analysis'] ?? $corpoDecodificado['analise'] ?? null)
                    : $corpo;
            } catch (JsonException) {
                $analise = $corpo;
            }
        } elseif (is_array($corpo)) {
            $analise = $corpo['analysis'] ?? $corpo['analise'] ?? null;
        }
    }

    if (!is_string($analise) || trim($analise) === '') {
        throw new RuntimeException('A resposta da Lambda não contém uma análise válida.');
    }

    return trim($analise);
}

function descreverTempo(int $codigo): array
{
    return match ($codigo) {
        0 => ['Céu limpo', '☀️'],
        1 => ['Predominantemente limpo', '🌤️'],
        2 => ['Parcialmente nublado', '⛅'],
        3 => ['Nublado', '☁️'],
        45, 48 => ['Neblina', '🌫️'],
        51, 53, 55 => ['Garoa', '🌦️'],
        56, 57 => ['Garoa congelante', '🌧️'],
        61, 63, 65 => ['Chuva', '🌧️'],
        66, 67 => ['Chuva congelante', '🌧️'],
        71, 73, 75, 77 => ['Neve', '❄️'],
        80, 81, 82 => ['Pancadas de chuva', '🌧️'],
        85, 86 => ['Pancadas de neve', '🌨️'],
        95, 96, 99 => ['Trovoadas', '⛈️'],
        default => ['Condição indisponível', '🌡️'],
    };
}

function escapar(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$modoTerminal = PHP_SAPI === 'cli';
$cidade = trim((string) ($modoTerminal
    ? ($argv[1] ?? 'Belo Horizonte')
    : ($_GET['cidade'] ?? '')));
$dados = null;
$erro = null;
$analiseIA = null;

if ($modoTerminal || $cidade !== '') {
    try {
        if ($cidade === '') {
            throw new InvalidArgumentException('Informe o nome de uma cidade.');
        }

        $dados = consultarClima($cidade);

        if (!$modoTerminal) {
            try {
                $analiseIA = consultarAnaliseIA($dados);
            } catch (RuntimeException | JsonException $e) {
                error_log('Falha ao consultar análise IA: ' . $e->getMessage());
            }
        }
    } catch (Throwable $e) {
        if ($modoTerminal) {
            fwrite(STDERR, 'ERRO: ' . $e->getMessage() . PHP_EOL);
            exit(1);
        }

        $erro = $e->getMessage();
    }
}

if ($modoTerminal) {
    $tempoAtual = descreverTempo((int) $dados['codigo_tempo']);

    echo PHP_EOL . "==================================" . PHP_EOL;
    echo "       WEATHERCLI - RELATÓRIO     " . PHP_EOL;
    echo "==================================" . PHP_EOL;
    echo "Local: {$dados['cidade']}, {$dados['regiao']} - {$dados['pais']}" . PHP_EOL;
    echo "Condição: {$tempoAtual[0]}" . PHP_EOL;
    printf("Temperatura: %.1f °C\n", $dados['temperatura']);
    printf("Sensação térmica: %.1f °C\n", $dados['sensacao']);
    printf("Umidade: %.0f%%\n", $dados['umidade']);
    printf("Vento: %.1f km/h\n", $dados['vento']);
    printf("Precipitação atual: %.1f mm\n", $dados['precipitacao']);

    foreach ($dados['previsao'] as $dia) {
        printf(
            "%s: mínima %.1f °C, máxima %.1f °C, chuva %.0f%%\n",
            $dia['data'],
            $dia['minima'],
            $dia['maxima'],
            $dia['chance_chuva']
        );
    }

    exit(0);
}
?>