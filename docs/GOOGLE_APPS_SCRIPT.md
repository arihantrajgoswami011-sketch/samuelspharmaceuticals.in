Google Apps Script: Store enquiries in a Google Sheet

1) Create a new Google Spreadsheet and note its ID (in the URL: /spreadsheets/d/SPREADSHEET_ID/).
2) Open Extensions → Apps Script and paste the script below, replacing SPREADSHEET_ID.

function doPost(e) {
  try {
    var payload = e.postData.contents;
    var data = JSON.parse(payload);

    // Simple honeypot check
    if (data.hp && data.hp.trim() !== '') {
      return ContentService.createTextOutput(JSON.stringify({status: 'error', message: 'spam'})).setMimeType(ContentService.MimeType.JSON);
    }

    var ss = SpreadsheetApp.openById('SPREADSHEET_ID');
    var sheet = ss.getSheetByName('Enquiries') || ss.insertSheet('Enquiries');
    sheet.appendRow([new Date(), data.name || '', data.company || '', data.email || '', data.phone || '', data.product || '', data.quantity || '', data.message || '', data.source || 'website']);

    // Optional: send notification email
    // MailApp.sendEmail('samuelspharmaceuticals@gmail.com', 'New Enquiry', JSON.stringify(data));

    return ContentService.createTextOutput(JSON.stringify({status: 'success'})).setMimeType(ContentService.MimeType.JSON);
  } catch (err) {
    return ContentService.createTextOutput(JSON.stringify({status: 'error', message: err.message})).setMimeType(ContentService.MimeType.JSON);
  }
}

3) Deploy → New Deployment → Select "Web app". Set "Who has access" to "Anyone" or "Anyone with link" (choose carefully).
4) Copy the web app URL and set `ENQUIRY_CONFIG.appsScriptUrl` in `assets/js/enquiry.js`. Set `ENQUIRY_CONFIG.enableAppsScript = true`.

Security note: Allowing anonymous requests is convenient but consider adding a verification token or reCAPTCHA if you expect high-volume or malicious traffic.