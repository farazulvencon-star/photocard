#!/bin/bash
# দরকার: openjdk-17-jdk-headless, android-sdk-platform-23, aapt, dalvik-exchange, zipalign, apksigner (Ubuntu/Debian)
# সই করার চাবি: KEYSTORE ও KEYPASS। আপডেট দিতে একই চাবি লাগবে।
set -e; cd "$(dirname "$0")"
J=/usr/lib/android-sdk/platforms/android-23/android.jar; JH=${JAVA17:-/usr/lib/jvm/java-17-openjdk-amd64}
rm -rf out; mkdir -p out/gen out/cls
aapt package -f -m -J out/gen -M AndroidManifest.xml -S res -I $J -F out/a.apk
$JH/bin/javac -nowarn -encoding UTF-8 -source 8 -target 8 -bootclasspath $J -d out/cls $(find src out/gen -name '*.java')
dalvik-exchange --dex --min-sdk-version=23 --output=out/classes.dex out/cls
(cd out && aapt add a.apk classes.dex >/dev/null)
zipalign -f 4 out/a.apk out/b.apk
apksigner sign --ks "$KEYSTORE" --ks-pass env:KEYPASS --out out/payment-app.apk out/b.apk
apksigner verify --verbose --min-sdk-version 23 out/payment-app.apk | grep -E "^Verif"
