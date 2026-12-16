<?php
// Minimal SMTP sink for local testing: accepts every message and appends it to a file.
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
        $cmd = strtoupper(substr(trim($line), 0, 4));
        switch ($cmd) {
            case 'EHLO':
                fwrite($conn, "250-sink\r\n250 8BITMIME\r\n");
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
