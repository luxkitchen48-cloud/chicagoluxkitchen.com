/**
 * Google Apps Script — Chicagoland Luxe Kitchen Contact Form Backend
 *
 * Setup:
 * 1. Create a Google Sheet (e.g., "Chicagoland Luxe Kitchen Leads").
 * 2. Open Extensions -> Apps Script.
 * 3. Paste this code into Code.gs and click Save.
 * 4. Click Deploy -> New deployment -> Select type: Web app.
 *    - Execute as: Me
 *    - Who has access: Anyone
 * 5. Copy the Web App URL and paste it into GOOGLE_SHEETS_WEBAPP_URL
 *    inside chicago_cabinet_co._contact.html.
 */

function doPost(e) {
  try {
    var sheet = SpreadsheetApp.getActiveSpreadsheet().getActiveSheet();
    var data = JSON.parse(e.postData.contents);

    // Add header row automatically if sheet is empty
    if (sheet.getLastRow() === 0) {
      sheet.appendRow([
        'Timestamp',
        'Full Name',
        'Email',
        'Phone',
        'Preferred Contact',
        'ZIP Code',
        'City / Neighbourhood',
        'Property Type',
        'Project Needs',
        'Project Description',
        'Timeline',
        'Budget',
        'Attached File Names',
        'Privacy Consent'
      ]);
    }

    sheet.appendRow([
      new Date(),
      data.fullName || '',
      data.email || '',
      data.phone || '',
      data.preferredContact || '',
      data.zipCode || '',
      data.city || '',
      data.propertyType || '',
      data.needs || '',
      data.description || '',
      data.timeline || '',
      data.budget || '',
      data.fileNames || '',
      data.consent ? 'Yes' : 'No'
    ]);

    return ContentService
      .createTextOutput(JSON.stringify({ status: 'success' }))
      .setMimeType(ContentService.MimeType.JSON);
  } catch (err) {
    return ContentService
      .createTextOutput(JSON.stringify({ status: 'error', message: err.toString() }))
      .setMimeType(ContentService.MimeType.JSON);
  }
}
