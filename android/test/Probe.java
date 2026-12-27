package bd.photocard.pay;
import java.io.*; import java.net.*; import java.util.Base64;
/** অ্যাপের আসল স্বাক্ষর ও ছাঁকনির কোড দিয়ে সাইটের সঙ্গে পরীক্ষা: Probe <কোড> <সময়ের তফাত> <JSON> অথবা Probe filter <প্রেরক> <SMS> */
public class Probe {
    public static void main(String[] a) throws Exception {
        if (a[0].equals("filter")) { System.out.println(Core.isMoney(a[1], a[2])); return; }
        String[] p = Core.pair(Base64.getUrlDecoder().decode(a[0])); byte[] b = a[2].getBytes(Core.UTF8); String t = "" + (System.currentTimeMillis() / 1000 + Long.parseLong(a[1]));
        HttpURLConnection h = (HttpURLConnection) new URL(p[0] + "/pay.php").openConnection(); h.setDoOutput(true); h.setRequestProperty("X-Device", p[1]); h.setRequestProperty("X-Time", t); h.setRequestProperty("X-Sign", Core.sign(p[2], t, b)); h.getOutputStream().write(b);
        int c = h.getResponseCode(); System.out.println(c + " " + new String((c < 400 ? h.getInputStream() : h.getErrorStream()).readAllBytes(), "UTF-8"));
    }
}
