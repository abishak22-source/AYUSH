This folder holds small working files made by the PHP code:
  rate-limit/        counters that stop one visitor from sending too many enquiries
  enquiries/         enquiries that are saved and waiting to be emailed
                     (a file is deleted as soon as its emails were sent)
  enquiries/failed/  enquiries that could NOT be emailed after several attempts.
                     READ THESE BY HAND and contact the customer.
  test-emails/       emails saved in test mode (MAIL_MODE=test), never sent
All are made automatically. Do not delete "enquiries/" while files are in it.
The log files (error.log, developer.log) are in the "logs" folder next to index.html.
