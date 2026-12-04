# Browser check

Dev-only, optional Playwright harness. It is not installed by Composer and is
not part of the application runtime.

```sh
cd tools/browser
npm ci
npx playwright install chromium
cd ../..
BASE_URL=http://127.0.0.1:8096 tools/browser/run.sh
```

Set `CONSUMER_URL=http://127.0.0.1:8098` to also check the external consumer's
AJAX-only list. The script expects the demo server on `BASE_URL`; `run.sh` starts
and stops it for you.
