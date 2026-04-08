<?php
/* © 2026 Ko1 "infograve" IMMR ( https://github.com/infograve/php_otp ) ----------
   Licensed under the MIT License ( https://opensource.org/licenses/mit-license.php ) */

  namespace Otp;

/*
    $argSharedSecret  : 共有鍵。 random_bytes(20 / 32 / 64) とか。
    $argAlgorithm     : ハッシュアルゴリズム SHA1 / SHA256 / SHA512
    $argDigits        : OTPの桁数 6 / 7 / 8
    $argCounter       : 呼び出し回数。 RFC上 64bit unsigned int なんだけど、 PHPにそんなものは無い。
                        5個位作って、ヒットした奴で同期するのが良いらしい。
*/
  function hotp_generate($argSharedSecret, $argAlgorithm = 'SHA1', $argDigits = 6, $argCounter) {
    if(empty($argSharedSecret)) throw new InvalidArgumentException('Invalid shared secret');

    $_algorithm = array_flip(['sha1', 'sha256', 'sha512']);
    if(!array_key_exists(strtolower($argAlgorithm), $_algorithm)) throw new InvalidArgumentException('Invalid OTP hash algorithm');

    $_digits = array_flip([6, 7, 8]);
    if(!array_key_exists(intval($argDigits), $_digits)) throw new InvalidArgumentException('Invalid OTP digits');

    $_digest = hash_hmac(strtolower($argAlgorithm), $argCounter, $argSharedSecret, true);
    $_lengthDigest = strlen($_digest);

    $_offset = ord($_digest[$_lengthDigest - 1]) & 0xf;
    $_binary = (
      ord($_digest[$_offset    ]) << 24 |
      ord($_digest[$_offset + 1]) << 16 |
      ord($_digest[$_offset + 2]) <<  8 |
      ord($_digest[$_offset + 3])
    );
    $_binary = $_binary & 0x7fffffff;
    $_otp = $_binary % pow(10, intval($argDigits));

    return str_pad($_otp, intval($argDigits), '0', STR_PAD_LEFT);
  }// -- /function hotp_generate($argSharedSecret, $argAlgorithm = 'SHA1', $argDigits = 6, $argCounter)

/*
    $argSharedSecret  : 公開鍵。 random_bytes(20 / 32 / 64) とか。
    $argAlgorithm     : ハッシュアルゴリズム SHA1 / SHA256 / SHA512
    $argDigits        : OTPの桁数 6 / 7 / 8
    $argDivide        : 何秒で1ステップに分割するか。30秒あたりが無難。
    $argOffset        : ステップのオフセット。
                        -1 ～ 1 辺りで検証するのが無難。
*/
  function totp_generate($argSharedSecret, $argAlgorithm = 'SHA1', $argDigits = 6, $argDivide = 30, $argOffset = 0) {
    if(empty($argSharedSecret)) throw new InvalidArgumentException('Invalid shared secret');

    $_timestep = intdiv(time(), $argDivide) + $argOffset;

    $_bytes = [];
    $_bytes[0] = chr($_timestep >> 56 & 0xff);
    $_bytes[1] = chr($_timestep >> 48 & 0xff);
    $_bytes[2] = chr($_timestep >> 40 & 0xff);
    $_bytes[3] = chr($_timestep >> 32 & 0xff);
    $_bytes[4] = chr($_timestep >> 24 & 0xff);
    $_bytes[5] = chr($_timestep >> 16 & 0xff);
    $_bytes[6] = chr($_timestep >>  8 & 0xff);
    $_bytes[7] = chr($_timestep       & 0xff);

    $_timestep = implode('', $_bytes);

    return hotp_generate($argSharedSecret, $argAlgorithm, $argDigits, $_timestep);
  }// -- /function totp_generate($argSharedSecret, $argAlgorithm = 'SHA1', $argDigits = 6, $argOffset = 0)

/*
    $argType          : hotp / totp
    $argIssuer        : サービス名
    $argAccountID     : アカウントID
    $argSharedSecret  : 公開鍵
    $argAlgorithm     : ハッシュアルゴリズム SHA1 / SHA256 / SHA512
    $argDigits        : OTPの桁数 6 / 7 / 8
    $argValue         : (HOTP)カウンター初期値 / (TOTP)時間ステップが何秒刻みか
*/
  function otpauthuri_generate($argType, $argIssuer, $argAccountID, $argSharedSecret, $argAlgorithm = 'SHA1', $argDigits = 6, $argValue) {
    $_type = array_flip(['hotp', 'totp']);
    if(!array_key_exists(strtolower($argType), $_type)) throw new InvalidArgumentException('Invalid OTP type');
    $_uri = 'otpauth://'. strtolower($argType);

    $_uri .= '/'. rawurlencode($argIssuer);

    $_uri .= ':'. rawurlencode($argAccountID);

    $_uri .= '?secret='. rawurlencode($argSharedSecret);

    $_uri .= '&issuer='. rawurlencode($argIssuer);

    $_algorithm = array_flip(['SHA1', 'SHA256', 'SHA512']);
    if(!array_key_exists(strtoupper($argAlgorithm), $_algorithm)) throw new InvalidArgumentException('Invalid OTP hash algorithm');
    $_uri .= '&algorithm='. strtoupper($argAlgorithm);

    $_digits = array_flip([6, 7, 8]);
    if(!array_key_exists(intval($argDigits), $_digits)) throw new InvalidArgumentException('Invalid OTP digits');
    $_uri .= '&digits='. intval($argDigits);

    switch(strtolower($argType)) {
      case 'hotp':
        $_uri .= '&counter='. abs(intval($argValue));
        break;
      case 'totp':
        $_period = array_flip([15, 30, 60]);
        if(!array_key_exists(intval($argValue), $_period)) throw new InvalidArgumentException('Invalid TOTP validity period');
        $_uri .= '&period='. intval($argValue);
        break;
    }// -- /switch(strtolower($argType))

    return $_uri;
  }// -- /function otpauthuri_generate($argType, $argIssuer, $argAccountID, $argSharedSecret, $argValue)
?>