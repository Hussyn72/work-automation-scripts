import smtplib
from email.mime.multipart import MIMEMultipart
from email.mime.text import MIMEText
from email.mime.base import MIMEBase
from email import encoders
import os

# Step 1: Generate PDF Content and Save to File
from fpdf import FPDF

class PDF(FPDF):
    def header(self):
        self.set_font('Arial', 'B', 12)
        self.cell(0, 10, 'Sample PDF', 0, 1, 'C')

    def footer(self):
        self.set_y(-15)
        self.set_font('Arial', 'I', 8)
        self.cell(0, 10, f'Page {self.page_no()}', 0, 0, 'C')

pdf = PDF()
pdf.add_page()
pdf.set_font("Arial", size=12)
pdf.cell(200, 10, txt="Hello, this is a sample PDF!", ln=True, align='C')

pdf_path = "/tmp/example.pdf"
pdf.output(pdf_path)

# Step 2: Configure Email Parameters
from_address = "services@tsim.mobi"
to_address = "recipient@example.com"
subject = "Your PDF Attachment"
body = "Hello,\n\nPlease find the attached PDF.\n\nRegards,\nTSIM Team"

# Step 3: Create Email with Attachment
msg = MIMEMultipart()
msg['From'] = from_address
msg['To'] = to_address
msg['Subject'] = subject

# Attach the email body
msg.attach(MIMEText(body, 'plain'))

# Attach the PDF file
with open(pdf_path, "rb") as attachment:
    part = MIMEBase("application", "octet-stream")
    part.set_payload(attachment.read())

# Encode the attachment to base64
encoders.encode_base64(part)
part.add_header(
    "Content-Disposition",
    f"attachment; filename={os.path.basename(pdf_path)}",
)
msg.attach(part)

# Step 4: Send Email
try:
    with smtplib.SMTP("smtp.gmail.com", 587) as server:  # Use your mail server's SMTP details
        server.starttls()
        server.login("your_email@gmail.com", "your_password")  # Replace with your email and app password
        server.send_message(msg)
        print("Email sent successfully!")
except Exception as e:
    print(f"Failed to send email: {e}")

# Step 5: Clean Up - Delete the PDF File
os.remove(pdf_path)

