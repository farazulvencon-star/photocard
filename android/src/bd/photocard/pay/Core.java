package bd.photocard.pay;

import java.nio.charset.Charset;
import java.util.Locale;
import java.util.regex.Pattern;
import javax.crypto.Mac;
import javax.crypto.spec.SecretKeySpec;

/** Android ছাড়াই পরীক্ষা করা যায় এমন অংশ: কোন SMS পাঠানো হবে, স্বাক্ষর, সংযোগের কোড। */
final class Core {
    static final Charset UTF8 = Charset.forName("UTF-8");
    private static final Pattern IN = Pattern.compile("received|cash ?in", Pattern.CASE_INSENSITIVE);
    private static final Pattern ID = Pattern.compile("t(r|x)[xn] ?id|\\b(tk|bdt|taka)\\b|৳", Pattern.CASE_INSENSITIVE);
    private static final Pattern SECRET = Pattern.compile("\\b(otp|pin|password|verification|security code)\\b", Pattern.CASE_INSENSITIVE);

    private Core() {}

    /** শুধু বিকাশ, নগদ ও রকেটের টাকা আসার SMS। OTP বা অন্য কোনো SMS ফোন ছাড়ে না। */
    static boolean isMoney(String from, String body) {
        if (from == null || body == null) return false;
        String s = from.replaceAll("[^A-Za-z0-9]", "").toLowerCase(Locale.US);
        boolean known = s.equals("bkash") || s.equals("nagad") || s.equals("16216") || s.equals("rocket") || s.equals("dbbl");
        return known && IN.matcher(body).find() && ID.matcher(body).find() && !SECRET.matcher(body.split("(?i)ref")[0]).find();
    }

    static String sign(String secret, String time, byte[] body) throws Exception {
        Mac m = Mac.getInstance("HmacSHA256");
        m.init(new SecretKeySpec(secret.getBytes(UTF8), "HmacSHA256"));
        m.update((time + "\n").getBytes(UTF8));
        StringBuilder b = new StringBuilder();
        for (byte x : m.doFinal(body)) b.append(String.format(Locale.US, "%02x", x & 0xff));
        return b.toString();
    }

    /** কোড খুলে {ঠিকানা, ফোনের নম্বর, চাবি} দেয়; ভুল হলে null */
    static String[] pair(byte[] decoded) {
        String[] p = new String(decoded, UTF8).split("\n");
        if (p.length != 3 || !p[0].matches("https?://[^\\s]+") || !p[1].matches("\\d{1,9}") || !p[2].matches("[0-9a-f]{64}")) return null;
        return p;
    }
}
