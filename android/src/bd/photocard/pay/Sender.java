package bd.photocard.pay;

import android.app.job.JobInfo;
import android.app.job.JobScheduler;
import android.content.ComponentName;
import android.content.Context;
import android.content.Intent;
import android.content.IntentFilter;
import android.content.SharedPreferences;
import android.database.Cursor;
import android.os.BatteryManager;
import java.io.ByteArrayOutputStream;
import java.io.IOException;
import java.io.InputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import org.json.JSONArray;
import org.json.JSONObject;

/** জমা SMS স্বাক্ষরসহ সাইটে পাঠায়। SMS না থাকলেও "চালু আছি" খবর যায়। */
final class Sender {
    static final int NOW = 1, BEAT = 2;

    private Sender() {}

    /** নেট এলেই পাঠানোর কাজ, আর ১৫ মিনিট পরপর খবর। ফোন আবার চালু হলেও থাকে। */
    static void plan(Context c, boolean now) {
        JobScheduler s = (JobScheduler) c.getSystemService(Context.JOB_SCHEDULER_SERVICE);
        ComponentName job = new ComponentName(c, SendJob.class);
        if (now) s.schedule(new JobInfo.Builder(NOW, job).setRequiredNetworkType(JobInfo.NETWORK_TYPE_ANY).setBackoffCriteria(30000, JobInfo.BACKOFF_POLICY_LINEAR).setPersisted(true).build());
        boolean has = false;
        for (JobInfo i : s.getAllPendingJobs()) if (i.getId() == BEAT) has = true;
        if (!has) s.schedule(new JobInfo.Builder(BEAT, job).setRequiredNetworkType(JobInfo.NETWORK_TYPE_ANY).setPeriodic(15 * 60 * 1000L).setPersisted(true).build());
    }

    /** সব গেলে true। একসঙ্গে দুবার চলে না। */
    static synchronized boolean flush(Context c) {
        Store st = Store.get(c);
        if (!st.paired()) return true;
        try {
            int before;
            do { before = st.count(); send(c, st, true); } while (st.count() > 0 && st.count() < before);
            st.prefs().edit().putLong("ok", System.currentTimeMillis()).putString("err", "").apply();
            return st.count() == 0;
        } catch (Exception e) {
            String m = e instanceof IOException && e.getMessage() != null && e.getMessage().startsWith("#") ? e.getMessage().substring(1) : "সাইটে পৌঁছানো যাচ্ছে না। ইন্টারনেট দেখুন।";
            st.prefs().edit().putString("err", m).apply();
            return false;
        }
    }

    private static void send(Context c, Store st, boolean again) throws Exception {
        SharedPreferences p = st.prefs();
        JSONArray list = new JSONArray();
        Cursor q = st.waiting();
        try {
            while (q.moveToNext()) list.put(new JSONObject().put("id", q.getLong(0)).put("from", q.getString(1)).put("body", q.getString(2)).put("at", q.getLong(3) + p.getLong("skew", 0)));
        } finally { q.close(); }
        Intent b = c.getApplicationContext().registerReceiver(null, new IntentFilter(Intent.ACTION_BATTERY_CHANGED));
        int level = b == null ? -1 : b.getIntExtra(BatteryManager.EXTRA_LEVEL, -1);
        JSONObject o = new JSONObject().put("sms", list).put("waiting", Math.max(0, st.count() - list.length()));
        if (level >= 0) o.put("battery", level * 100 / Math.max(1, b.getIntExtra(BatteryManager.EXTRA_SCALE, 100)));
        byte[] body = o.toString().getBytes(Core.UTF8);
        String time = String.valueOf(System.currentTimeMillis() / 1000 + p.getLong("skew", 0));

        HttpURLConnection h = (HttpURLConnection) new URL(p.getString("url", "") + "/pay.php").openConnection();
        try {
            h.setConnectTimeout(8000); h.setReadTimeout(12000); h.setInstanceFollowRedirects(false); h.setDoOutput(true); h.setRequestMethod("POST");
            h.setRequestProperty("Content-Type", "application/json; charset=utf-8");
            h.setRequestProperty("X-Device", p.getString("id", "")); h.setRequestProperty("X-Time", time);
            h.setRequestProperty("X-Sign", Core.sign(p.getString("key", ""), time, body));
            h.setFixedLengthStreamingMode(body.length);
            h.getOutputStream().write(body);
            int code = h.getResponseCode();
            if (code == 403) throw new IOException("#সাইট এই ফোনকে চিনছে না। অ্যাডমিন থেকে আবার জোড়া দিন।");
            if (code != 200 && code != 409) throw new IOException("#সাইট সাড়া দিচ্ছে না (" + code + ")।");
            JSONObject r = new JSONObject(read(code == 200 ? h.getInputStream() : h.getErrorStream()));
            if (code == 409) { // ফোনের ঘড়ি ভুল: সাইটের সময় ধরে আবার
                if (!again) throw new IOException("#ফোনের সময় ঠিক করুন।");
                p.edit().putLong("skew", r.getLong("time") - System.currentTimeMillis() / 1000).commit();
                send(c, st, false); return;
            }
            JSONArray done = r.getJSONArray("done");
            for (int i = 0; i < done.length(); i++) st.sent(done.getLong(i));
        } finally { h.disconnect(); }
    }

    private static String read(InputStream in) throws IOException {
        ByteArrayOutputStream o = new ByteArrayOutputStream(); byte[] b = new byte[4096]; int n;
        while (in != null && (n = in.read(b)) > 0 && o.size() < 100000) o.write(b, 0, n);
        return new String(o.toByteArray(), Core.UTF8);
    }
}
