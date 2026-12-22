<?php
/** Pengirim pesan: WhatsApp (API Fonnte) dan email (SMTP Gmail). Kredensial di app/config.php. */

function format_nomor_wa($no_hp) {
    $hp = preg_replace('/[^0-9]/', '', (string)$no_hp);
    if ($hp === '') return '';
    if (strpos($hp, '0') === 0) {
        $hp = '62' . substr($hp, 1);
    } elseif (strpos($hp, '8') === 0) {
        $hp = '62' . $hp;
    }
    return $hp;
}

function kirim_whatsapp($no_hp, $pesan) {
    $token = (string)config('wa_token');
    $target = format_nomor_wa($no_hp);
    if ($token === '' || $target === '' || !function_exists('curl_init')) {
        return false;
    }
    $ch = curl_init('https://api.fonnte.com/send');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_HTTPHEADER     => ['Authorization: ' . $token],
        CURLOPT_POSTFIELDS     => [
            'target'  => $target,
            'message' => $pesan,
        ],
    ]);
    $resp = curl_exec($ch);
    $err  = curl_errno($ch);
    curl_close($ch);
    return ($err === 0 && $resp !== false);
}

function kirim_email($to, $subject, $htmlBody) {
    ['user' => $user, 'pass' => $pass, 'nama' => $fromName] = config('smtp');
    if ($user === '' || $pass === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $fp = @fsockopen('ssl://smtp.gmail.com', 465, $errno, $errstr, 10);
    if (!$fp) {
        return false;
    }
    $read = function() use ($fp) {
        $res = '';
        while ($line = fgets($fp, 515)) {
            $res .= $line;
            if (substr($line, 3, 1) === ' ') break;
        }
        return $res;
    };
    $send = function($cmd) use ($fp, $read) {
        fwrite($fp, $cmd . "\r\n");
        return $read();
    };

    $read();
    $send('EHLO localhost');
    $send('AUTH LOGIN');
    $send(base64_encode($user));
    $auth = $send(base64_encode($pass));
    if (strpos($auth, '235') !== 0) {
        fclose($fp);
        return false;
    }
    $send('MAIL FROM:<' . $user . '>');
    $send('RCPT TO:<' . $to . '>');
    $send('DATA');

    $headers  = "From: " . $fromName . " <" . $user . ">\r\n";
    $headers .= "To: <" . $to . ">\r\n";
    $headers .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n\r\n";

    $res = $send($headers . $htmlBody . "\r\n.");
    $send('QUIT');
    fclose($fp);
    return strpos($res, '250') === 0;
}
