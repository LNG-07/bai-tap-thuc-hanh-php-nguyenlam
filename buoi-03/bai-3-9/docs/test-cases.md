# Bảng kiểm thử form - Buổi 3

Các kịch bản kiểm thử bắt buộc theo mục 3.8 và 3.9: dữ liệu đúng, dữ liệu thiếu, dữ liệu sai định dạng / ngoài khoảng giá trị, upload file không hợp lệ và dữ liệu chứa HTML/JavaScript.

## 1. Form liên hệ (`lien-he.php` - Mục 3.8)

| Mã TC | Nhóm test | Dữ liệu đầu vào | Kết quả mong đợi |
| --- | --- | --- | --- |
| LH-01 | Dữ liệu đúng | Họ tên `Lê Văn Hào`, Email `HAOVANLE@EDU.VN`, Chủ đề `Hỗ trợ kỹ thuật`, Nội dung >= 10 ký tự, Ảnh PNG hợp lệ (< 2MB) | Redirect PRG (`302 -> 200`), hiện thông báo thành công, email chuẩn hóa chữ thường, ảnh được đổi tên lưu trong `uploads/avatars/`, tải lại trang (F5) không hiện lại thông báo |
| LH-02 | Dữ liệu thiếu | Gửi form để trống tất cả các trường | Báo lỗi từng trường: Họ tên, Email, Nội dung, Ảnh đại diện; không lưu file |
| LH-03 | Sai định dạng và giữ dữ liệu | Họ tên `Nguyễn Minh`, Email `abc@sai`, Nội dung `ngắn` (4 ký tự), không chọn ảnh | Báo lỗi ở Email, Nội dung, Ảnh đại diện; giữ lại giá trị đã nhập ở các ô text |
| LH-04 | Upload giả mạo ảnh | File có nội dung PHP `<?php echo 'hacked'; ?>` đổi đuôi thành `shell.jpg` | `finfo` phát hiện sai MIME, từ chối lưu và báo lỗi ở trường Ảnh đại diện |
| LH-05 | Upload quá dung lượng | File ảnh dung lượng > 2MB | Server từ chối và báo lỗi vượt quá 2MB |
| LH-06 | Dữ liệu chứa HTML/JS (XSS) | Họ tên `<b>Lan</b>`, Nội dung `<script>alert(1)</script> kiểm thử xss`, kèm ảnh hợp lệ | Không chạy `alert(1)`, không in đậm thẻ `<b>`; hiển thị đúng dạng văn bản đã encode HTML |

## 2. Form thêm sách mới (`them-sach.php` - Mục 3.9)

| Mã TC | Nhóm test | Dữ liệu đầu vào | Kết quả mong đợi |
| --- | --- | --- | --- |
| TS-01 | Dữ liệu đúng | ISBN `978-604-009-999-1`, Tên `Mạng máy tính`, Tác giả `Nguyễn An`, Thể loại `Công nghệ thông tin`, Năm `2025`, Tổng số bản `15`, kèm ảnh bìa PNG hợp lệ | Hợp lệ, redirect PRG hiển thị kết quả và ảnh bìa đã đổi tên trong `uploads/covers/` |
| TS-02 | Dữ liệu thiếu | Bỏ trống ISBN, Tên sách, Tác giả, Tổng số bản | Báo lỗi dưới từng ô bắt buộc tương ứng |
| TS-03 | Trùng ISBN / ngoài khoảng giá trị | ISBN `978-604-001-101-1` (đã có trong danh mục mẫu), Năm `1800`, Tổng số bản `0` | Báo lỗi trùng ISBN, năm ngoài `1900-2027`, tổng số bản ngoài `1-1000`; giữ lại dữ liệu đã nhập |
| TS-04 | Dữ liệu chứa HTML/JS (XSS) | Tên sách `"><img src=x onerror=alert(1)>`, Mô tả `<script>alert('xss')</script>` | Khi báo lỗi và khi hiện kết quả đều encode bằng `htmlspecialchars`, không thực thi JS |

## 3. Form đăng ký mượn sách (`muon-sach.php` - Mục 3.9)

| Mã TC | Nhóm test | Dữ liệu đầu vào | Kết quả mong đợi |
| --- | --- | --- | --- |
| MS-01 | Dữ liệu đúng | MSSV `225002007`, Họ tên `Nguyễn Hữu Lâm`, Email `225002007@STUDENT.EDU.VN`, SĐT `0912 345 678`, Sách `978-604-001-101-1`, Ngày mượn hôm nay, Hạn trả sau 14 ngày | Hợp lệ, chuẩn hóa email chữ thường, redirect PRG hiển thị thông báo thành công |
| MS-02 | Dữ liệu thiếu | Bỏ trống MSSV, Họ tên, Email, SĐT, không chọn sách | Báo lỗi ngay dưới từng ô nhập tương ứng |
| MS-03 | Sai định dạng và nghiệp vụ | MSSV `AB`, Email `sai-email`, SĐT `12345`, Sách `978-604-005-512-5` (còn 0 bản), Hạn trả sau ngày mượn 70 ngày | Báo lỗi định dạng MSSV/email/SĐT, sách hết bản khả dụng và vượt thời hạn tối đa 60 ngày |
| MS-04 | Dữ liệu chứa HTML/JS (XSS) | Họ tên `<b>Độc giả</b>`, Ghi chú `<script>alert(1)</script>` | Dữ liệu hiển thị nguyên dạng văn bản đã encode HTML ở cả ô input lẫn hộp kết quả |
