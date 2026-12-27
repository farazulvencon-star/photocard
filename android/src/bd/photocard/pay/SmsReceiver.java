package bd.photocard.pay;

import android.content.BroadcastReceiver;
import android.content.Context;
import android.content.Intent;
import android.provider.Telephony;
import android.telephony.SmsMessage;

public class SmsReceiver extends BroadcastReceiver {
    @Override public void onReceive(final Context c, Intent i) {
        if (!Telephony.Sms.Intents.SMS_RECEIVED_ACTION.equals(i.getAction())) return;
        SmsMessage[] parts = Telephony.Sms.Intents.getMessagesFromIntent(i);
        if (parts == null || parts.length == 0 || parts[0] == null) return;
        StringBuilder b = new StringBuilder(); // লম্বা SMS কয়েক ভাগে আসে
        for (SmsMessage m : parts) if (m != null && m.getMessageBody() != null) b.append(m.getMessageBody());
        String from = parts[0].getDisplayOriginatingAddress();
        if (!Core.isMoney(from, b.toString())) return;
        Store.get(c).add(from, b.toString(), System.currentTimeMillis() / 1000);
        Sender.plan(c, true);
        final PendingResult r = goAsync();
        new Thread(new Runnable() { @Override public void run() { try { Sender.flush(c); } finally { r.finish(); } } }).start();
    }
}
