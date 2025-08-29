<?php
// calculadora.php — Calculadora científica en un solo archivo (HTML + PHP + CSS)
// Ejecuta este archivo en un servidor con PHP (Apache/Nginx o PHP built-in: php -S localhost:8000)

// -------------------- Estado inicial --------------------
$display = $_POST['display'] ?? '0';
$acc     = $_POST['acc']     ?? '';
$op      = $_POST['op']      ?? '';
$angle   = $_POST['angle']   ?? 'DEG'; // DEG | RAD
$msg     = '';

// Normaliza display (solo caracteres válidos para números)
$display = str_replace([',', ' '], ['.', ''], $display);
if ($display === '' || $display === 'NaN' || $display === '∞' || $display === '-∞') {
    $display = '0';
}

function toFloat($v) {
    // Permite notación científica
    if (is_numeric($v)) return (float)$v;
    return (float)0;
}

function formatNum($x) {
    if (!is_finite($x)) return $x > 0 ? '∞' : ($x < 0 ? '-∞' : 'NaN');
    // Evita ceros -0
    if (abs($x) < 1e-15) $x = 0.0;
    // Usa notación científica si es muy grande/pequeño
    if (($x !== 0.0) && (abs($x) >= 1e12 || abs($x) < 1e-9)) {
        return sprintf('%.10e', $x);
    }
    // Recorta decimales innecesarios
    $s = rtrim(rtrim(sprintf('%.12f', $x), '0'), '.');
    return $s === '' ? '0' : $s;
}

function deg2rad_if($x, $mode) { return $mode === 'DEG' ? deg2rad($x) : $x; }
function rad2deg_if($x, $mode) { return $mode === 'DEG' ? rad2deg($x) : $x; }

function compute($a, $op, $b, &$err) {
    $x = toFloat($a); $y = toFloat($b);
    switch ($op) {
        case '+': return $x + $y;
        case '-': return $x - $y;
        case '×': return $x * $y;
        case '÷': if ($y == 0.0) { $err = 'División por cero'; return NAN; } return $x / $y;
        case '^': return $x ** $y;
        default:  return $y; // si no hay operador, retorna b
    }
}

function apply_unary($func, $v, $mode, &$err) {
    $x = toFloat($v);
    switch ($func) {
        case 'sin':  return sin(deg2rad_if($x, $mode));
        case 'cos':  return cos(deg2rad_if($x, $mode));
        case 'tan':  return tan(deg2rad_if($x, $mode));
        case 'asin': return rad2deg_if(asin($x), $mode);
        case 'acos': return rad2deg_if(acos($x), $mode);
        case 'atan': return rad2deg_if(atan($x), $mode);
        case 'ln':   return log($x);
        case 'log':  return log10($x);
        case 'sqrt':
            if ($x < 0) {
                $err = 'Raíz de número negativo';
                return NAN;
            }
            return sqrt($x);
        case 'exp':  return exp($x);
        case 'abs':  return abs($x);
        case 'inv':
            if ($x == 0.0) {
                $err = 'División por cero';
                return NAN;
            }
            return 1.0 / $x;
        case 'sq':   return $x ** 2;
        default:     return $x;
    }
}

// -------------------- Lógica del botón pulsado --------------------
$press = $_POST['press'] ?? null;
if ($press !== null) {
    if (preg_match('/^[0-9]$/', $press)) {
        // Dígitos
        $display = ($display === '0') ? $press : ($display . $press);
    } elseif ($press === '.') {
        if (strpos($display, '.') === false) {
            $display .= '.';
        }
    } elseif (in_array($press, ['+', '-', '×', '÷', '^'])) {
        // Operadores binarios
        if ($op !== '' && $acc !== '' ) {
            $err = '';
            $tmp = compute($acc, $op, $display, $err);
            if ($err) { $msg = $err; $display = 'NaN'; }
            else      { $display = formatNum($tmp); }
            $acc = $display;
            $display = '0';
            $op = $press;
        } else {
            $acc = $display;
            $display = '0';
            $op = $press;
        }
    } elseif ($press === '=') {
        if ($op !== '' && $acc !== '') {
            $err = '';
            $res = compute($acc, $op, $display, $err);
            if ($err) { $msg = $err; $display = 'NaN'; }
            else      { $display = formatNum($res); }
            $acc = '';
            $op = '';
        }
    } elseif ($press === 'C') {
        $display = '0'; $acc = ''; $op = ''; $msg = '';
    } elseif ($press === '⌫') {
        $display = strlen($display) > 1 ? substr($display, 0, -1) : '0';
    } elseif ($press === 'π') {
        $display = formatNum(M_PI);
    } elseif ($press === 'e') {
        $display = formatNum(M_E);
    } elseif (in_array($press, ['sin','cos','tan','asin','acos','atan','ln','log','sqrt','exp','abs','inv','sq'])) {
        $err = '';
        $res = apply_unary($press, $display, $angle, $err);
        if ($err) { $msg = $err; $display = 'NaN'; }
        else      { $display = formatNum($res); }
    } elseif ($press === 'DEG/RAD') {
        $angle = ($angle === 'DEG') ? 'RAD' : 'DEG';
    }
}

?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Calculadora Científica PHP</title>
<style>
    :root {
        --bg: #0f1220;
        --panel: #151a2b;
        --panel-2: #1b2238;
        --text: #e8ecf1;
        --muted: #93a0b5;
        --accent: #5aa9ff;
        --accent-2: #9d7bff;
        --danger: #ff6b6b;
        --good: #3ddc97;
        --shadow: 0 10px 25px rgba(0,0,0,.35);
        --num-bg: #1a2239;
        --num-border: rgba(255,255,255,.07);
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
        margin: 0; padding: 24px;
        background: radial-gradient(1000px 600px at 10% 10%, #151a2b 0%, #0f1220 40%, #0b0e19 100%);
        color: var(--text);
        font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, "Helvetica Neue", Arial;
        display: grid; place-content: center;
        min-height: 100vh;
    }
    .calc {
        width: min(420px, 92vw);
        background: linear-gradient(180deg, var(--panel) 0%, var(--panel-2) 100%);
        border-radius: 20px; box-shadow: var(--shadow);
        padding: 18px; border: 1px solid rgba(255,255,255,.06);
        overflow: hidden;
    }
    .topbar { display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; }
    .brand { font-weight: 700; letter-spacing: .4px; opacity: .9; }
    .angle {
        padding: 6px 10px; border-radius: 999px; background: rgba(154, 226, 255, .08);
        border: 1px solid rgba(154, 226, 255, .25); font-size: 12px; color: var(--accent);
    }
    .display {
        width: 100%; text-align: right; font-size: clamp(28px, 6vw, 40px);
        padding: 18px; border-radius: 16px; background: #0c1022; border: 1px solid rgba(255,255,255,.06);
        box-shadow: inset 0 0 0 1px rgba(255,255,255,.02);
        margin-bottom: 12px; font-variant-numeric: tabular-nums;
        color: #dff3ff;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .msg { height: 18px; font-size: 12px; color: var(--muted); text-align: right; margin: 4px 6px 10px; }
    .grid {
        display: grid; 
        gap: 8px;
        grid-template-columns: repeat(5, 1fr);
    }
    button {
        appearance: none; border: 0; cursor: pointer; 
        height: 52px;
        border-radius: 12px; 
        font-size: 16px; 
        color: var(--text); 
        font-weight: 600;
        background: var(--num-bg); 
        border: 1px solid var(--num-border);
        box-shadow: 0 2px 4px rgba(0,0,0,.25);
        transition: all .1s ease;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    button:hover { 
        filter: brightness(1.15); 
        transform: translateY(-1px);
        box-shadow: 0 4px 6px rgba(0,0,0,.3);
    }
    button:active { 
        transform: translateY(1px); 
        box-shadow: 0 1px 2px rgba(0,0,0,.2);
    }
    .key-num {
        background: var(--num-bg);
        color: #e8ecf1;
    }
    .key-op { 
        background: linear-gradient(180deg, #1b2744 0%, #16213a 100%); 
        color: #5aa9ff;
    }
    .key-fn { 
        background: linear-gradient(180deg, #2a1e44 0%, #1c1533 100%); 
        color: #daccff; 
        font-size: 14px;
    }
    .key-ac { 
        background: linear-gradient(180deg, #44202a 0%, #2b1620 100%); 
        color: #ff8a97; 
    }
    .key-eq { 
        background: linear-gradient(180deg, #114b2f 0%, #0c3421 100%); 
        color: #8effc6; 
    }
    .col-2 { grid-column: span 2; }
    
    /* Asegurar que todos los botones tengan el mismo tamaño */
    button, .key-num, .key-op, .key-fn, .key-ac, .key-eq {
        min-height: 52px;
    }
    
    /* Responsividad mejorada */
    @media (max-width: 480px) {
        .calc {
            padding: 12px;
            border-radius: 16px;
        }
        .grid {
            gap: 6px;
        }
        button {
            height: 46px;
            font-size: 14px;
            border-radius: 10px;
        }
        button, .key-num, .key-op, .key-fn, .key-ac, .key-eq {
            min-height: 46px;
        }
        .display {
            padding: 12px;
            font-size: clamp(24px, 8vw, 36px);
        }
    }
</style>
</head>
<body>
<div class="calc">
    <div class="topbar">
        <div class="brand">Calculadora Científica</div>
        <div class="angle">Modo: <strong><?php echo htmlspecialchars($angle); ?></strong></div>
    </div>

    <form method="post">
        <input class="display" type="text" name="display" value="<?php echo htmlspecialchars($display); ?>" readonly />
        <div class="msg"><?php echo htmlspecialchars($msg); ?></div>

        <input type="hidden" name="acc" value="<?php echo htmlspecialchars($acc); ?>" />
        <input type="hidden" name="op" value="<?php echo htmlspecialchars($op); ?>" />
        <input type="hidden" name="angle" value="<?php echo htmlspecialchars($angle); ?>" />

        <div class="grid">
            <button class="key-fn" name="press" value="DEG/RAD" title="Cambiar grados/radianes" type="submit">DEG/RAD</button>
            <button class="key-fn" name="press" value="sin" type="submit">sin</button>
            <button class="key-fn" name="press" value="cos" type="submit">cos</button>
            <button class="key-fn" name="press" value="tan" type="submit">tan</button>
            <button class="key-ac" name="press" value="C" type="submit">C</button>

            <button class="key-fn" name="press" value="asin" type="submit">asin</button>
            <button class="key-fn" name="press" value="acos" type="submit">acos</button>
            <button class="key-fn" name="press" value="atan" type="submit">atan</button>
            <button class="key-fn" name="press" value="ln" type="submit">ln</button>
            <button class="key-fn" name="press" value="log" type="submit">log</button>

            <button class="key-fn" name="press" value="sqrt" type="submit">√</button>
            <button class="key-fn" name="press" value="sq" type="submit">x²</button>
            <button class="key-fn" name="press" value="exp" type="submit">exp</button>
            <button class="key-fn" name="press" value="abs" type="submit">abs</button>
            <button class="key-op" name="press" value="^" type="submit">^</button>

            <button class="key-num" name="press" value="7" type="submit">7</button>
            <button class="key-num" name="press" value="8" type="submit">8</button>
            <button class="key-num" name="press" value="9" type="submit">9</button>
            <button class="key-op" name="press" value="÷" type="submit">÷</button>
            <button class="key-fn" name="press" value="inv" type="submit">1/x</button>

            <button class="key-num" name="press" value="4" type="submit">4</button>
            <button class="key-num" name="press" value="5" type="submit">5</button>
            <button class="key-num" name="press" value="6" type="submit">6</button>
            <button class="key-op" name="press" value="×" type="submit">×</button>
            <button class="key-fn" name="press" value="π" type="submit">π</button>

            <button class="key-num" name="press" value="1" type="submit">1</button>
            <button class="key-num" name="press" value="2" type="submit">2</button>
            <button class="key-num" name="press" value="3" type="submit">3</button>
            <button class="key-op" name="press" value="-" type="submit">−</button>
            <button class="key-fn" name="press" value="e" type="submit">e</button>

            <button class="key-ac" name="press" value="⌫" type="submit">⌫</button>
            <button class="key-num col-2" name="press" value="0" type="submit">0</button>
            <button class="key-num" name="press" value="." type="submit">.</button>
            <button class="key-eq" name="press" value="=" type="submit">=</button>
        </div>
    </form>
</div>
</body>
</html>