# hotp_generate
hotp_generate — HMACベースのワンタイムパスワードを生成する

## 説明
```php
hotp_generate(string $argSharedSecret, string $argAlgorithm = 'SHA1', int $argDigits = 6, int $argCounter): string
```
HOTP を生成します。
ブルートフォース対策は組み込まれていないので、外で対策してください。

## パラメータ
<dl>
  <dt>argSharedSecret</dt>
  <dd>共有鍵。 random_bytes(20 / 32 / 64) 辺りで生成してください。</dd>
  <dt>argAlgorithm</dt>
  <dd>ハッシュアルゴリズム。 SHA1 / SHA256 / SHA512 のどれか。</dd>
  <dt>argDigits</dt>
  <dd>ワンタイムパスワードの桁数。 6～8 のどれか。</dd>
  <dt>argCounter</dt>
  <dd>呼び出し回数(カウンタ)</dd>
</dl>

## 戻り値
HOTP を文字列で返します。

## 例
```php
<?php
  require_once('/path/to/otp.php');

  $secret = "\xc0\x9c\x6b\x63\xd7\x07\x12\x67\xe1\x30\x1b\xa3\xc6\xcd\xf4\x82\x2e\x5d\x2a\xe1";
  $counter = 13;
  echo Otp\hotp_generate($secret, 'SHA1', 6, $counter);
?>
```
上の例の出力は以下となります。
```php
542601
```



# totp_generate
totp_generate — 時刻ベースのワンタイムパスワードを生成する

## 説明
```php
totp_generate(string $argSharedSecret, string $argAlgorithm = 'SHA1', int $argDigits = 6, int $argDivide = 30, int $argOffset = 0): string
```
TOTP を生成します。
ブルートフォース対策は組み込まれていないので、外で対策してください。

## パラメータ
<dl>
  <dt>argSharedSecret</dt>
  <dd>共有鍵。 random_bytes(20 / 32 / 64) 辺りで生成してください。</dd>
  <dt>argAlgorithm</dt>
  <dd>ハッシュアルゴリズム。 SHA1 / SHA256 / SHA512 のどれか。</dd>
  <dt>argDigits</dt>
  <dd>ワンタイムパスワードの桁数。 6～8 のどれか。</dd>
  <dt>argDivide</dt>
  <dd>1ステップを何秒刻みにするか。</dd>
  <dt>argOffset</dt>
  <dd>現在時刻からのオフセット</dd>
</dl>

## 戻り値
TOTP を文字列で返します。

## 例
```php
<?php
  require_once('/path/to/otp.php');

  $secret = "\xc0\x9c\x6b\x63\xd7\x07\x12\x67\xe1\x30\x1b\xa3\xc6\xcd\xf4\x82\x2e\x5d\x2a\xe1";
  $offset = 0;
  echo Otp\totp_generate($secret, 'SHA1', 6, 30, $offset);
?>
```
上の例の出力は、たとえば以下のようになります。
```php
484405
```



# otpauthuri_generate
otpauthuri_generate — otpauth URIを生成する

## 説明
```php
otpauthuri_generate(string $argType, string $argIssuer, string $argAccountID, string $argSharedSecret, string $argAlgorithm = 'SHA1', int $argDigits = 6, int $argValue): string
```
otpauth URI を生成します。

## パラメータ
<dl>
  <dt>argType</dt>
  <dd>OTPの種類。 hotp / totp のどちらか。</dd>
  <dt>argIssuer</dt>
  <dd>発行者。大体はサービスの名称。</dd>
  <dt>argAccountID</dt>
  <dd>ユーザーアカウント。</dd>
  <dt>argSharedSecret</dt>
  <dd>共通秘密鍵を base32 エンコードしたもの。</dd>
  <dt>argAlgorithm</dt>
  <dd>ハッシュアルゴリズム。 SHA1 / SHA256 / SHA512 のどれか。</dd>
  <dt>argDigits</dt>
  <dd>ワンタイムパスワードの桁数。 6～8 のどれか。</dd>
  <dt>argValue</dt>
  <dd>argType の値により意味が変わります。
    hotp の場合はカウンターの初期値、 totp の場合は1ステップが何秒刻みか。
  </dd>
</dl>

## 戻り値
otpauth URI を文字列で返します。

## 例
拙作の php_base32 ライブラリを使用しています。
```php
<?php
  require_once('/path/to/base32.php');
  require_once('/path/to/otp.php');

  $service = 'service';
  $userid = 'user';
  $secret = Base32\base32_encode("\xc0\x9c\x6b\x63\xd7\x07\x12\x67\xe1\x30\x1b\xa3\xc6\xcd\xf4\x82\x2e\x5d\x2a\xe1");
  echo Otp\otpauthuri_generate('totp', $service, $userid, $secret, 'SHA1', 6, 30);
?>
```
上の例の出力は以下となります。
```php
otpauth://totp/service:user?secret=YCOGWY6XA4JGPYJQDOR4NTPUQIXF2KXB&issuer=service&algorithm=SHA1&digits=6&period=30
```

## 注意
ソフトによって、各パラメーターの値が無視される場合があります。
特に GoogleAuthenticator は アルゴリズム SHA1 、 パスワード桁数 6桁、 TOTP の1ステップは30秒に固定ですので、これらの値を用いるのが良いと思います。
