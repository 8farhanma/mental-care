<?php
// Minimal SMTP sink for local testing: accepts every message and appends it to a file.
// It also accepts any AUTH LOGIN or AUTH PLAIN login, so an .env that holds real
// SMTP credentials still works; the credentials are read and thrown away.
// Usage: php smtp-sink.php <port> <outfile>
[$_, $port, $out] = $argv;
$server = stream_socket_server("tcp://127.0.0.1:{$port}", $errno, $errstr);
if (! $server) {
    fwrite(STDERR, "listen failed: {$errstr}\n");
    exit(1);
}
fwrite(STDOUT, "listening on {$port}\n");
while ($conn = stream_socket_accept($server, -1)) {
    fwrite($conn, "220 sink ESMTP\r\n");
    $inData = false;
    $msg    = '';
    $auth   = 0; // AUTH lines still expected from the client
    while (($line = fgets($conn)) !== false) {
        if ($inData) {
            if (rtrim($line, "\r\n") === '.') {
                file_put_contents($out, $msg . "\n----- END MESSAGE -----\n", FILE_APPEND);
                $inData = false;
                $msg    = '';
                fwrite($conn, "250 OK queued\r\n");
            } else {
                $msg .= $line;
            }
            continue;
        }
        if ($auth > 0) {
            $auth--;
            fwrite($conn, $auth > 0 ? "334 \r\n" : "235 Authentication successful\r\n");
            continue;
        }
        $cmd = strtoupper(substr(trim($line), 0, 4));
        switch ($cmd) {
            case 'EHLO':
                fwrite($conn, "250-sink\r\n250-AUTH LOGIN PLAIN\r\n250 8BITMIME\r\n");
                break;
            case 'AUTH':
                // LOGIN: user and password follow; PLAIN: inline, or one line follows
                $parts = preg_split('/\s+/', trim($line));
                $mech  = strtoupper($parts[1] ?? '');
                if ($mech === 'PLAIN' && isset($parts[2])) {
                    fwrite($conn, "235 Authentication successful\r\n");
                } else {
                    $auth = $mech === 'PLAIN' ? 1 : 2;
                    fwrite($conn, "334 \r\n");
                }
                break;
            case 'DATA':
                $inData = true;
                fwrite($conn, "354 End data with <CR><LF>.<CR><LF>\r\n");
                break;
            case 'QUIT':
                fwrite($conn, "221 Bye\r\n");
                fclose($conn);
                continue 3;
            default:
                fwrite($conn, "250 OK\r\n");
        }
    }
    fclose($conn);
}
