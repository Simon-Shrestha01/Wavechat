<?php
// Minimal SMTP helper: smtp_send_raw($smtp, $from, $to, $data)
// $smtp = ['host'=>..., 'port'=>..., 'username'=>..., 'password'=>..., 'encryption'=>'tls']
function smtp_send_raw($smtp, $from, $to, $data) {
    $host = $smtp['host'] ?? 'localhost';
    $port = $smtp['port'] ?? 25;
    $timeout = 10;

    $remote = sprintf('%s:%d', $host, $port);
    $errno = 0; $errstr = '';
    $fp = stream_socket_client($remote, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT);
    if (!$fp) {
        throw new Exception("Could not connect to SMTP server: $errstr ($errno)");
    }
    stream_set_timeout($fp, $timeout);

    $get = function() use ($fp) {
        $res = '';
        while (($line = fgets($fp, 515)) !== false) {
            $res .= $line;
            if (isset($line[3]) && $line[3] === ' ') break;
        }
        return $res;
    };

    // read banner
    $banner = $get();
    error_log('SMTP banner: ' . trim($banner));
    if ($banner === false) { fclose($fp); return false; }

    fwrite($fp, "EHLO localhost\r\n");
    $ehlo = $get();
    error_log('SMTP EHLO response: ' . trim($ehlo));

    $encryption = strtolower($smtp['encryption'] ?? '');
    if (($encryption === 'tls' || $port == 587) && strpos($ehlo, 'STARTTLS') !== false) {
        fwrite($fp, "STARTTLS\r\n");
        $res = $get();
        if (strpos($res, '220') === 0) {
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                fclose($fp);
                throw new Exception('Failed to enable TLS for SMTP connection');
            }
            fwrite($fp, "EHLO localhost\r\n");
            $ehlo = $get();
            error_log('SMTP EHLO after STARTTLS: ' . trim($ehlo));
        } else {
            error_log('SMTP STARTTLS failed: ' . trim($res));
        }
    }

    if (!empty($smtp['username'])) {
        fwrite($fp, "AUTH LOGIN\r\n");
        $get();
        fwrite($fp, base64_encode($smtp['username']) . "\r\n");
        $get();
        fwrite($fp, base64_encode($smtp['password']) . "\r\n");
        $authRes = $get();
        if (strpos($authRes, '235') !== 0) {
            fclose($fp);
            throw new Exception('SMTP auth failed: ' . trim($authRes));
        }
    }

    fwrite($fp, "MAIL FROM:<{$from}>\r\n");
    $get();
    fwrite($fp, "RCPT TO:<{$to}>\r\n");
    $get();
    fwrite($fp, "DATA\r\n");
    $dataStart = $get();
    error_log('SMTP DATA response: ' . trim($dataStart));
    $normalized = preg_replace('/(?<!\r)\n/', "\r\n", $data);
    fwrite($fp, $normalized . "\r\n.\r\n");
    $dataRes = $get();
    error_log('SMTP DATA end response: ' . trim($dataRes));
    fwrite($fp, "QUIT\r\n");
    fclose($fp);

    return strpos($dataRes, '250') === 0 || strpos($dataRes, '354') === 0 || strpos($dataRes, '250 ') === 0;
}
