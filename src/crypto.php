<?php
function xor_stream_encrypt(string $data, string $key): string{
    $data_bytes = array_values(unpack('C*', $data));
    $key_bytes = array_values(unpack('C*', $key));
    $klen = count($key_bytes);
    if ($klen === 0) return $data; 

    $out = [];
    for ($i = 0, $n = count($data_bytes); $i < $n; $i++) {
        $out[$i] = $data_bytes[$i] ^ $key_bytes[$i % $klen];
    }

    return pack('C*', ...$out);
}

function encrypt_for_db(string $plaintext, string $key): string{
    $cipher = xor_stream_encrypt($plaintext, $key);
    return base64_encode($cipher);
}

function decrypt_from_db(string $b64cipher, string $key): string{
    $cipher = base64_decode($b64cipher, true);
    if ($cipher === false) return '';
    $plain = xor_stream_encrypt($cipher, $key);
    return $plain;
}
?>