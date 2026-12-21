# Module AI — Qwen 2.5, RAG và đồ thị tài liệu

Có [code mẫu citation](Examples/README.md) tại `/modules/ai/examples`: bản nháp, snapshot bất biến, kiểm tra quote/version qua queue và audit. Đây là validator cấu trúc; hai model reranker/verifier vẫn phải tự huấn luyện theo RQ.

> **Yêu cầu bắt buộc trước khi phát triển:** [Bộ yêu cầu AI 2.0](REQUIREMENTS.md), [chuẩn tự build model](../../AI_REQUIREMENTS_STANDARD.md) và [nguồn tham khảo](../../REFERENCE_SOURCES.md). Hai task mới là learned reranker và claim verifier/no-answer; phải có huấn luyện/checkpoint/đánh giá riêng. Cấm API bên thứ ba theo LOCAL-01..03; cấu hình hiện tại chưa phải bằng chứng đã có allowlist/deny-egress, xem [audit](../../IMPLEMENTATION_AUDIT.md).

Yêu cầu nghiệp vụ, main flow và tiêu chí chấp nhận: [REQUIREMENTS.md](REQUIREMENTS.md). Phần bên dưới là hướng dẫn kỹ thuật/vận hành hiện tại, cần phân biệt với phạm vi yêu cầu đích.

## Sử dụng

Đăng nhập ERP và mở /modules/ai. Thư viện hiển thị theo cây: Bộ tài liệu → Tài liệu → Phiên bản, hỗ trợ mở/thu gọn, tìm kiếm tên và tải nhánh khi mở để tránh tải toàn bộ thư viện.

1. Tạo bộ tài liệu và tải PDF có lớp văn bản, DOCX, TXT hoặc Markdown (UTF-8).
2. Chờ phiên bản chuyển sang **Sẵn sàng**. Tác vụ đồ thị chạy độc lập sau đó.
3. Mở **Hỏi đáp**, nhập câu hỏi. Bấm [1], [2] trong câu trả lời để mở trích dẫn, rồi **Mở đoạn nguồn** để xem vị trí và tải file gốc.
4. Mở **Đồ thị tri thức** để tìm node, kéo node, phóng to/thu nhỏ, xem chứng cứ của cạnh và duyệt quan hệ AI đề xuất.
5. Chủ bộ tài liệu có thể chia sẻ quyền đọc bằng email tài khoản ERP đã tồn tại. Super Admin có quyền quản lý tất cả.

Nút Đọc Markdown mở trình đọc có mục lục trang/mục, Markdown nguồn và tải file .md. Heading, danh sách, bảng và code được render bằng CommonMark; HTML nhúng, liên kết nguy hiểm và ảnh theo dõi từ xa bị chặn. Nội dung trích dẫn và câu trả lời cũng được render Markdown.

PDF dùng tọa độ block/dòng để đọc theo cột và chuẩn hóa đoạn văn. Ký hiệu/công thức không khôi phục đáng tin cậy được đánh dấu, giữ bản trích xuất để đối chiếu và loại khỏi đoạn RAG ở mức dòng được phát hiện. Đây là phát hiện theo heuristic, không bảo đảm khôi phục mọi công thức hoặc bảng phức tạp. Nút Đối chiếu PDF mở đúng trang gốc. DOCX giữ heading/danh sách và chuyển bảng có cấu trúc sang Markdown.

Bản Markdown được lưu riêng tư theo phiên bản. Các chunk cũ giữ nguyên cho đến khi một phiên bản lập chỉ mục mới sẵn sàng; mở trình đọc cho bản cũ chỉ tạo cache Markdown qua queue, không đổi chứng cứ lịch sử.

PDF scan cần OCR trước khi nhập. Bản hiện tại không tự nhận dạng ảnh. DOCX/TXT/Markdown trích dẫn theo đoạn/mục, không gán số trang giả.

## Khởi động lại stack

Ollama, ERP và Qdrant đều chạy trong Docker. ERP gọi http://ollama:11434 trong mạng Compose; Ollama không mở cổng ra host. Trên Mac hiện tại, container Ollama chạy CPU. Cấu hình chỉ nạp một model cùng lúc để phù hợp với bộ nhớ Docker.

    docker compose --profile mysql --profile ai up -d ollama qdrant db_mysql
    docker compose --profile mysql --profile ai exec ollama ollama pull qwen2.5:7b
    docker compose --profile mysql --profile ai exec ollama ollama pull bge-m3
    docker compose --profile mysql --profile ai build app
    docker compose --profile mysql --profile ai up -d --no-build --renew-anon-volumes
    docker compose --profile mysql --profile ai exec app php artisan migrate --force
    docker compose --profile mysql --profile ai exec app php artisan optimize:clear
    docker compose --profile mysql --profile ai exec app php artisan ai:status

Chỉ dùng --renew-anon-volumes sau khi build image mới để nhận vendor mới. Dữ liệu MySQL và Qdrant nằm trên named volumes; tài liệu nằm trong storage/app/private/ai. Không xóa volume dữ liệu khi khởi động lại. Các model nằm trong storage/ollama/models và được bind mount vào Ollama; volume ollama_data chỉ chứa trạng thái của dịch vụ. Cần sao lưu cả thư mục model nếu muốn bảo toàn toàn bộ dữ liệu khi chuyển máy. Thư mục này đã được loại khỏi Git và Docker build context.

Các container app, worker, ai-graph-worker và scheduler dùng chung image erp-app:latest. Worker ưu tiên ai-chat,ai,default; worker đồ thị dùng ai-graph. Timeout lập chỉ mục 1200 giây, retry_after 1500 giây. Tác vụ lỗi tài liệu được thử lại từ giao diện; tác vụ xóa vector tự thử lại tối đa 5 lần.

## Cấu hình

Super Admin mở /modules/ai/settings để chỉnh Ollama URL và model Qwen 2.5, kiểm tra model đã tải và kết nối Qdrant.

    AI_OLLAMA_URL=http://ollama:11434
    AI_CHAT_MODEL=qwen2.5:7b
    AI_EMBEDDING_MODEL=bge-m3
    AI_QDRANT_URL=http://qdrant:6333
    DB_QUEUE_RETRY_AFTER=1500

Embedding mặc định 1024 chiều, cosine, collection erp_ai_bge_m3. Khi đổi embedding phải dùng collection vector mới và lập chỉ mục lại toàn bộ nguồn; không trộn vector từ các model khác nhau. Qdrant chỉ truy cập được trong mạng Compose, không mở cổng ra host.

Giới hạn ban đầu: 20 MB/file, 2 triệu ký tự đã trích xuất, 2000 đoạn/file; đoạn 1800 ký tự với overlap 250. Truy xuất tối đa 8 đoạn. Các giá trị ở Config/rag.php.

## Nguồn, phiên bản và đồ thị

- Lưu SHA-256, vị trí trang/mục/đoạn và file riêng tư theo phiên bản.
- Phiên bản cũ tiếp tục phục vụ cho tới khi bản mới hoàn thành embeddings và đồ thị cấu trúc. Bản nhập mới lỗi không thay thế bản hiện hành.
- Truy xuất kết hợp dense vector, từ khóa và mở rộng một bước qua quan hệ đã xác nhận. Lọc quyền trước truy xuất và kiểm tra lại version/chunk trong SQL sau khi đọc Qdrant.
- Đồ thị cấu trúc có toàn bộ đoạn. Trích xuất quan hệ AI giới hạn **12 đoạn đầu mỗi phiên bản** để kiểm soát chi phí; giao diện ghi rõ giới hạn này. Quan hệ AI lưu câu chứng cứ và ở trạng thái đề xuất cho tới khi được duyệt.
- Đồ thị hiển thị tối đa 300 node/800 cạnh mỗi góc nhìn. Đây là hybrid graph-assisted RAG, chưa bao gồm community/global summarization của Microsoft GraphRAG.
- Backend kiểm tra mã nguồn và trích nguyên văn của từng ý trả lời. Kiểm tra này xác minh vị trí chứng cứ; mức độ chứng cứ thực sự hỗ trợ ý trả lời vẫn cần đánh giá nội dung.
- Hội thoại chỉ chủ hội thoại được xem. Khi nguồn bị xóa/thay phiên bản, câu trả lời lịch sử có nguồn đó được đánh dấu cần hỏi lại.
- Xóa tài liệu vô hiệu hóa nguồn SQL ngay và đưa xóa vector vào queue. Vector chưa dọn xong không được truy xuất vì chỉ các version hiện hành còn tồn tại mới hợp lệ.
- Mọi màn hình và đường dẫn tải file/đoạn nguồn đều kiểm tra quyền module và quyền đọc bộ tài liệu. Nội dung mô hình và file được escape trước khi hiển thị HTML.

## Kiểm tra

    docker compose --profile mysql --profile ai exec -T app php Modules/AI/Tests/verify.php
    docker compose --profile mysql --profile ai exec -T app php Modules/AI/Tests/live.php

verify.php dùng dữ liệu tạm trong transaction, giả lập HTTP model/vector để kiểm tra phân quyền, trích dẫn giả, nguồn mâu thuẫn, phiên bản cũ, lỗi embedding, idempotency, xóa nguồn và render giao diện.

live.php dùng BGE-M3, Qdrant và model chat thật trên tài liệu tiếng Việt tổng hợp. Kiểm tra lập chỉ mục, truy xuất, câu trả lời có trích dẫn và trích xuất quan hệ. Các record SQL và collection Qdrant thử nghiệm được dọn sau khi chạy. Thời gian chạy tùy phần cứng.

Chưa xác nhận hiệu năng ở quy mô lớn hoặc độ chính xác trên tài liệu doanh nghiệp thực tế. Cần bộ câu hỏi có đáp án và nguồn chuẩn của doanh nghiệp để đánh giá recall, mức hỗ trợ của trích dẫn và tỷ lệ trả lời khi thiếu chứng cứ.
