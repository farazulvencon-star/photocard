package bd.photocard.pay;

import android.Manifest;
import android.app.Activity;
import android.app.AlertDialog;
import android.content.DialogInterface;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.database.Cursor;
import android.graphics.Typeface;
import android.net.Uri;
import android.os.Bundle;
import android.os.PowerManager;
import android.provider.Settings;
import android.text.format.DateUtils;
import android.util.Base64;
import android.view.View;
import android.widget.Button;
import android.widget.EditText;
import android.widget.LinearLayout;
import android.widget.ScrollView;
import android.widget.TextView;

public class MainActivity extends Activity {
    private LinearLayout box;

    @Override protected void onCreate(Bundle b) { super.onCreate(b); if (b == null) link(getIntent()); }
    @Override protected void onNewIntent(Intent i) { super.onNewIntent(i); setIntent(i); link(i); }
    @Override protected void onResume() { super.onResume(); draw(); if (Store.get(this).paired()) { Sender.plan(this, false); push(); } }
    @Override public void onRequestPermissionsResult(int r, String[] p, int[] g) { draw(); }

    private void link(Intent i) {
        Uri u = i == null ? null : i.getData();
        if (u != null && "photocardpay".equals(u.getScheme()) && u.getLastPathSegment() != null) ask(u.getLastPathSegment());
    }

    /** লিংকে চাপ পড়লেও মালিকের সম্মতি ছাড়া নতুন সাইটে জোড়া লাগে না। */
    private void ask(String code) {
        String[] x = null;
        try { x = Core.pair(Base64.decode(code.trim(), Base64.URL_SAFE | Base64.NO_PADDING)); } catch (IllegalArgumentException e) { /* নিচে জানানো হয় */ }
        if (x == null) { tell("কোডটি ঠিক নয়। অ্যাডমিন থেকে আবার কপি করুন।"); return; }
        if (!x[0].startsWith("https://")) { tell("সাইটে HTTPS (SSL) চালু করে তারপর ফোন যোগ করুন।"); return; }
        final String[] p = x;
        new AlertDialog.Builder(this).setTitle("এই সাইটে জোড়া দেবেন?").setMessage(p[0] + "\n\nবিকাশ, নগদ ও রকেটের টাকা আসার SMS এই সাইটে যাবে। অন্য কোনো SMS যাবে না।")
            .setPositiveButton("জোড়া দিন", new DialogInterface.OnClickListener() { @Override public void onClick(DialogInterface d, int w) {
                Store.get(MainActivity.this).prefs().edit().clear().putString("url", p[0]).putString("id", p[1]).putString("key", p[2]).commit();
                Sender.plan(MainActivity.this, true); draw(); push();
                if (!allowed()) requestPermissions(new String[]{Manifest.permission.RECEIVE_SMS}, 1);
            } }).setNegativeButton("না", null).show();
    }

    private boolean allowed() { return checkSelfPermission(Manifest.permission.RECEIVE_SMS) == PackageManager.PERMISSION_GRANTED; }
    private void tell(String s) { new AlertDialog.Builder(this).setMessage(s).setPositiveButton("ঠিক আছে", null).show(); }

    private void push() {
        new Thread(new Runnable() { @Override public void run() { Sender.flush(getApplicationContext()); runOnUiThread(new Runnable() { @Override public void run() { if (!isDestroyed()) draw(); } }); } }).start();
    }

    private void draw() {
        final Store st = Store.get(this);
        int pad = dp(20);
        ScrollView sv = new ScrollView(this);
        box = new LinearLayout(this); box.setOrientation(LinearLayout.VERTICAL); box.setPadding(pad, pad, pad, pad); sv.addView(box);
        boolean battery = ((PowerManager) getSystemService(POWER_SERVICE)).isIgnoringBatteryOptimizations(getPackageName());
        if (!st.paired()) {
            text("ফোনটি এখনো জোড়া হয়নি", 24, true, 0xff17130a);
            text("সাইটের অ্যাডমিন প্যানেলে \"অটো ভেরিফাই\" থেকে ফোন যোগ করুন। সেখানকার QR কোড এই ফোনের ক্যামেরা দিয়ে স্ক্যান করুন, অথবা কোডটি নিচে বসান।", 17, false, 0xff3d382c);
            final EditText e = new EditText(this); e.setHint("সংযোগের কোড"); e.setMinLines(3); box.addView(e);
            button("জোড়া দিন", new View.OnClickListener() { @Override public void onClick(View v) { ask(e.getText().toString()); } });
        } else {
            String err = st.prefs().getString("err", ""); long ok = st.prefs().getLong("ok", 0);
            boolean good = allowed() && err.isEmpty() && ok > 0;
            text(!allowed() ? "SMS পড়ার অনুমতি নেই" : !err.isEmpty() ? "সাইটে যাচ্ছে না" : ok == 0 ? "সংযোগ হচ্ছে…" : "চালু আছে", 28, true, good ? 0xff0b6b3a : 0xffc4122b);
            if (!err.isEmpty()) text(err, 17, false, 0xffc4122b);
            text(st.prefs().getString("url", "") + (ok > 0 ? "\nশেষ যোগাযোগ: " + DateUtils.getRelativeTimeSpanString(ok) : "") + (st.count() > 0 ? "\nপাঠানো বাকি: " + st.count() + "টি" : ""), 16, false, 0xff3d382c);
            if (!allowed()) {
                text("অনুমতি না এলে: ফোনের Settings > Apps > পেমেন্ট অ্যাপ-এ গিয়ে ওপরের ডান কোণের মেনু থেকে \"Allow restricted settings\" দিন, তারপর Permissions থেকে SMS চালু করুন।", 16, false, 0xff3d382c);
                button("SMS-এর অনুমতি দিন", new View.OnClickListener() { @Override public void onClick(View v) { requestPermissions(new String[]{Manifest.permission.RECEIVE_SMS}, 1); } });
                button("ফোনের সেটিংস খুলুন", new View.OnClickListener() { @Override public void onClick(View v) { open(Settings.ACTION_APPLICATION_DETAILS_SETTINGS); } });
            }
            if (!battery) {
                text("ফোন যেন অ্যাপটি বন্ধ না করে, সে জন্য ব্যাটারির বাধা তুলে দিন।", 16, false, 0xff3d382c);
                button("সব সময় চালু রাখুন", new View.OnClickListener() { @Override public void onClick(View v) { open(Settings.ACTION_REQUEST_IGNORE_BATTERY_OPTIMIZATIONS); } });
            }
            button("এখনই যোগাযোগ করুন", new View.OnClickListener() { @Override public void onClick(View v) { push(); } });
            text("আসা টাকার SMS", 20, true, 0xff17130a);
            Cursor c = st.latest();
            try {
                if (c.getCount() == 0) text("এখনো কোনো টাকার SMS আসেনি।", 16, false, 0xff3d382c);
                while (c.moveToNext()) text((c.getInt(3) == 1 ? "✓ পাঠানো হয়েছে  " : "… পাঠানো বাকি  ") + c.getString(0) + ", " + DateUtils.getRelativeTimeSpanString(c.getLong(2) * 1000) + "\n" + c.getString(1), 15, false, 0xff3d382c);
            } finally { c.close(); }
            button("সাইট থেকে আলাদা করুন", new View.OnClickListener() { @Override public void onClick(View v) {
                new AlertDialog.Builder(MainActivity.this).setMessage("আলাদা করলে পেমেন্ট আর নিজে মিলবে না। করবেন?").setPositiveButton("আলাদা করুন", new DialogInterface.OnClickListener() { @Override public void onClick(DialogInterface d, int w) { st.prefs().edit().clear().commit(); draw(); } }).setNegativeButton("না", null).show();
            } });
        }
        setContentView(sv);
    }

    private void open(String action) {
        try { startActivity(new Intent(action, Uri.parse("package:" + getPackageName()))); } catch (RuntimeException e) { tell("ফোনের Settings থেকে নিজে চালু করুন।"); }
    }
    private int dp(int v) { return Math.round(v * getResources().getDisplayMetrics().density); }
    private void text(String s, int sp, boolean bold, int color) {
        TextView t = new TextView(this); t.setText(s); t.setTextSize(sp); t.setTextColor(color); t.setPadding(0, dp(6), 0, dp(8)); if (bold) t.setTypeface(Typeface.DEFAULT_BOLD); box.addView(t);
    }
    private void button(String s, View.OnClickListener l) { Button b = new Button(this); b.setText(s); b.setTextSize(17); b.setMinHeight(dp(50)); b.setOnClickListener(l); box.addView(b); }
}
