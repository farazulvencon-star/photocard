package bd.photocard.pay;

import android.app.job.JobParameters;
import android.app.job.JobService;

public class SendJob extends JobService {
    @Override public boolean onStartJob(final JobParameters p) {
        new Thread(new Runnable() { @Override public void run() { boolean ok = Sender.flush(SendJob.this); jobFinished(p, !ok && p.getJobId() == Sender.NOW); } }).start();
        return true;
    }
    @Override public boolean onStopJob(JobParameters p) { return p.getJobId() == Sender.NOW; }
}
