package bd.photocard.pay;

import android.content.ContentValues;
import android.content.Context;
import android.content.SharedPreferences;
import android.database.Cursor;
import android.database.sqlite.SQLiteDatabase;
import android.database.sqlite.SQLiteOpenHelper;

/** ইন্টারনেট না থাকলেও SMS হারায় না: আগে ফোনে জমা, পরে পাঠানো। */
final class Store extends SQLiteOpenHelper {
    private static Store one;
    private final SharedPreferences prefs;

    static synchronized Store get(Context c) {
        if (one == null) one = new Store(c.getApplicationContext());
        return one;
    }

    private Store(Context c) {
        super(c, "queue.db", null, 1);
        prefs = c.getSharedPreferences("pair", Context.MODE_PRIVATE);
    }

    @Override public void onCreate(SQLiteDatabase d) {
        d.execSQL("CREATE TABLE sms (id INTEGER PRIMARY KEY AUTOINCREMENT, sender TEXT NOT NULL, body TEXT NOT NULL, at INTEGER NOT NULL, sent INTEGER NOT NULL DEFAULT 0)");
    }

    @Override public void onUpgrade(SQLiteDatabase d, int a, int b) {}

    SharedPreferences prefs() { return prefs; }
    boolean paired() { return prefs.contains("key"); }

    void add(String from, String body, long at) {
        ContentValues v = new ContentValues();
        v.put("sender", from); v.put("body", body); v.put("at", at);
        getWritableDatabase().insert("sms", null, v);
        getWritableDatabase().delete("sms", "sent = 1 AND at < ?", new String[]{String.valueOf(at - 30L * 86400)});
    }

    Cursor waiting() { return getReadableDatabase().rawQuery("SELECT id, sender, body, at FROM sms WHERE sent = 0 ORDER BY id LIMIT 20", null); }
    Cursor latest() { return getReadableDatabase().rawQuery("SELECT sender, body, at, sent FROM sms ORDER BY id DESC LIMIT 15", null); }

    int count() {
        Cursor c = getReadableDatabase().rawQuery("SELECT COUNT(*) FROM sms WHERE sent = 0", null);
        try { return c.moveToFirst() ? c.getInt(0) : 0; } finally { c.close(); }
    }

    void sent(long id) { getWritableDatabase().execSQL("UPDATE sms SET sent = 1 WHERE id = " + id); }
}
