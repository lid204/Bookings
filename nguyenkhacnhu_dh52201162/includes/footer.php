</div> <style>
    /* Nút tròn nổi bật để bật/tắt chat */
    #chat-toggle-btn {
        position: fixed;
        bottom: 20px;
        right: 20px;
        z-index: 2147483647; /* Số lớn nhất để luôn nổi lên trên */
        background: #2563EB; /* Màu xanh */
        color: white;
        border: none;
        border-radius: 50px;
        padding: 12px 24px;
        font-family: sans-serif;
        font-size: 15px;
        font-weight: 700;
        box-shadow: 0 4px 15px rgba(37, 99, 235, 0.3);
        cursor: pointer;
        display: flex; align-items: center; gap: 8px;
        line-height: normal;
    }
    #chat-toggle-btn:hover { transform: translateY(-3px); box-shadow: 0 6px 20px rgba(37, 99, 235, 0.4); }

    /* Khung cửa sổ chat */
    #chat-window {
        position: fixed;
        bottom: 80px; 
        right: 20px;
        width: 350px;
        height: 450px;
        background: white;
        border-radius: 16px;
        box-shadow: 0 5px 30px rgba(0,0,0,0.2);
        z-index: 2147483647;
        display: none; /* Mặc định ẩn */
        flex-direction: column;
        overflow: hidden;
        border: 1px solid #E2E8F0;
        font-family: sans-serif;
    }

    /* Header của chat */
    .chat-header {
        background: #0F172A; /* Màu xanh đen */
        color: white;
        padding: 15px;
        font-weight: 700;
        font-size: 16px;
        display: flex; justify-content: space-between; align-items: center;
    }

    /* Phần nội dung chat */
    .chat-body {
        flex: 1;
        padding: 15px;
        overflow-y: auto;
        background: #F8FAFC;
        display: flex; flex-direction: column; gap: 10px;
    }

    /* Bong bóng chat */
    .bot-msg, .user-msg {
        padding: 10px 14px;
        border-radius: 12px;
        max-width: 85%;
        font-size: 14px;
        line-height: 1.5;
        word-wrap: break-word;
    }

    .bot-msg {
        align-self: flex-start;
        background: white;
        border: 1px solid #E2E8F0;
        color: #333;
        border-top-left-radius: 2px;
    }

    .user-msg {
        align-self: flex-end;
        background: #2563EB;
        color: white;
        border-top-right-radius: 2px;
    }

    /* Các nút chọn (Options) */
    .chat-options { display: flex; flex-direction: column; gap: 6px; margin-top: 5px; }
    .chat-options button {
        background: white;
        border: 1px solid #2563EB;
        color: #2563EB;
        padding: 10px;
        border-radius: 8px;
        cursor: pointer;
        font-size: 13px; font-weight: 600;
        transition: 0.2s;
        text-align: center;
        width: 100%;
    }
    .chat-options button:hover { background: #2563EB; color: white; }

    /* Khu vực nhập liệu */
    .chat-input-area {
        padding: 10px;
        border-top: 1px solid #E2E8F0;
        background: white;
        display: flex; gap: 10px; align-items: center;
    }
    #chat-input {
        flex: 1;
        padding: 10px 15px;
        border: 1px solid #E2E8F0;
        border-radius: 20px;
        outline: none;
        font-size: 14px;
    }
    #chat-input:focus { border-color: #2563EB; }
    .btn-send {
        background: #2563EB;
        color: white;
        border: none;
        width: 40px; height: 40px;
        border-radius: 50%;
        cursor: pointer;
        display: flex; align-items: center; justify-content: center;
        font-size: 18px;
    }

    /* Reset ảnh trong chat để không bị vỡ */
    #chat-window img, #chat-toggle-btn img {
        display: inline !important;
        max-width: none !important;
        height: auto !important;
        margin: 0 !important;
    }
</style>

<button id="chat-toggle-btn" onclick="toggleChat()">
    💬 <span>Trợ lý Ảo</span>
</button>

<div id="chat-window">
    <div class="chat-header">
        <span>🤖 Tư vấn đặt lịch</span>
        <button onclick="toggleChat()" style="background:none; border:none; color:white; font-size:24px; cursor:pointer;">&times;</button>
    </div>
    
    <div class="chat-body" id="chat-body">
        <div class="bot-msg">Xin chào! 👋<br>Bạn có thể nhắn tin trực tiếp để hỏi lịch trống.<br>Ví dụ: <i>"Ngày mai phòng Studio còn trống không?"</i></div>
        <div class="chat-options">
             <button onclick="startMenuBooking()">📋 Xem Menu Chọn</button>
        </div>
    </div>

    <div class="chat-input-area">
        <input type="text" id="chat-input" placeholder="Nhập tin nhắn..." onkeypress="handleEnter(event)">
        <button class="btn-send" onclick="sendUserMessage()">➤</button>
    </div>
</div>

<script>
    // ĐƯỜNG DẪN API (QUAN TRỌNG: Hãy đảm bảo đường dẫn này đúng)
    // Nếu bạn đang ở trang chủ, nó là 'actions/chatbot_api.php'
    // Nếu bạn đang ở trang con, có thể cần sửa lại.
    const API_URL = 'actions/chatbot_api.php'; 
    
    let bookingData = {}; 

    function toggleChat() {
        const chat = document.getElementById('chat-window');
        if (chat.style.display === 'flex') {
            chat.style.display = 'none';
        } else {
            chat.style.display = 'flex';
            setTimeout(() => document.getElementById('chat-input').focus(), 100);
        }
    }

    function addMsg(text, type) {
        const chatBody = document.getElementById('chat-body');
        const div = document.createElement('div');
        div.className = type === 'bot' ? 'bot-msg' : 'user-msg';
        div.innerHTML = text;
        chatBody.appendChild(div);
        chatBody.scrollTop = chatBody.scrollHeight;
    }

    function handleEnter(e) { if (e.key === 'Enter') sendUserMessage(); }

    function sendUserMessage() {
        const input = document.getElementById('chat-input');
        const text = input.value.trim();
        if (!text) return;

        addMsg(text, 'user');
        input.value = '';
        addMsg("<i>Đang kiểm tra...</i>", 'bot');

        fetch(API_URL, {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'action=chat_message&message=' + encodeURIComponent(text)
        })
        .then(res => res.json())
        .then(res => {
            document.querySelector('.bot-msg:last-child').remove();
            addMsg(res.message, 'bot');

            if (res.confirm_booking) {
                bookingData.service_id = res.service_id;
                bookingData.date = res.date;
                bookingData.duration = res.duration; 
                let html = `
                <div class="chat-options">
                    <button style="background:#10B981; border-color:#10B981; color:white;" 
                            onclick="confirmBooking('${res.time}', '${res.service_name}: ${res.label}')">
                        ✅ Chốt đơn (${res.label})
                    </button>
                    <button style="background:#EF4444; border-color:#EF4444; color:white;" 
                            onclick="addMsg('Đã hủy.', 'bot'); this.parentElement.remove();">
                        ❌ Hủy
                    </button>
                </div>`;
                document.getElementById('chat-body').insertAdjacentHTML('beforeend', html);
                document.getElementById('chat-body').scrollTop = document.getElementById('chat-body').scrollHeight;
            }
            else if (res.slots && res.slots.length > 0) {
                bookingData.service_id = res.service_id;
                bookingData.date = res.date;
                bookingData.duration = 1;
                let html = '<div class="chat-options">';
                res.slots.forEach(slot => {
                    html += `<button onclick="confirmBooking('${slot.time}', '${slot.label}')">${slot.label}</button>`;
                });
                html += '</div>';
                document.getElementById('chat-body').insertAdjacentHTML('beforeend', html);
                document.getElementById('chat-body').scrollTop = document.getElementById('chat-body').scrollHeight;
            }
        })
        .catch(err => {
            // Xóa tin nhắn "Đang kiểm tra..." nếu lỗi
            const loading = document.querySelector('.bot-msg:last-child');
            if(loading && loading.innerHTML.includes('Đang kiểm tra')) loading.remove();
            
            addMsg("❌ Lỗi kết nối: Không tìm thấy file API. Hãy kiểm tra lại thư mục actions.", 'bot');
            console.error(err);
        });
    }

    function startMenuBooking() {
        addMsg("📋 Tôi muốn chọn theo Menu", 'user');
        
        fetch(API_URL, { method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded'}, body: 'action=get_services' })
        .then(res => res.json())
        .then(res => {
            addMsg("Bạn muốn đặt dịch vụ nào?", 'bot');
            let html = '<div class="chat-options">';
            res.data.forEach(s => html += `<button onclick="selectService(${s.id}, '${s.name}')">${s.name}</button>`);
            html += '</div>';
            document.getElementById('chat-body').insertAdjacentHTML('beforeend', html);
            document.getElementById('chat-body').scrollTop = document.getElementById('chat-body').scrollHeight;
        })
        .catch(err => {
             addMsg("❌ Lỗi kết nối API.", 'bot');
        });
    }

    function selectService(id, name) {
        bookingData.service_id = id;
        addMsg(name, 'user');
        addMsg("Chọn ngày bạn muốn đặt:", 'bot');
        let today = new Date().toISOString().split('T')[0];
        let html = `<div class="chat-options"><input type="date" style="padding:10px; border:1px solid #ccc; border-radius:8px; width:100%" min="${today}" onchange="selectDate(this.value)"></div>`;
        document.getElementById('chat-body').insertAdjacentHTML('beforeend', html);
        document.getElementById('chat-body').scrollTop = document.getElementById('chat-body').scrollHeight;
    }

    function selectDate(date) {
        bookingData.date = date;
        addMsg("Ngày " + date, 'user');
        addMsg("<i>Đang tải giờ trống...</i>", 'bot');
        fetch(API_URL, {
            method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `action=check_availability&service_id=${bookingData.service_id}&date=${bookingData.date}`
        })
        .then(res => res.json())
        .then(res => {
            document.querySelector('.bot-msg:last-child').remove();
            if (res.slots) { 
                addMsg(res.message, 'bot');
                let html = '<div class="chat-options">';
                res.slots.forEach(slot => html += `<button onclick="confirmBooking('${slot.time}', '${slot.label}')">${slot.label}</button>`);
                html += '</div>';
                document.getElementById('chat-body').insertAdjacentHTML('beforeend', html);
            } else { addMsg(res.message, 'bot'); }
            document.getElementById('chat-body').scrollTop = document.getElementById('chat-body').scrollHeight;
        });
    }

    function confirmBooking(time, label) {
        const opts = document.querySelector('.chat-options:last-child');
        if(opts) opts.remove();
        
        addMsg(label, 'user');
        addMsg("⏳ Đang xử lý đặt lịch...", 'bot');
        const duration = bookingData.duration ? bookingData.duration : 1;
        
        fetch(API_URL, {
            method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `action=book_slot&service_id=${bookingData.service_id}&date=${bookingData.date}&start_time=${time}&duration=${duration}`
        })
        .then(res => res.json())
        .then(res => {
            document.querySelector('.bot-msg:last-child').remove();
            if(res.status === 'success') { addMsg("✅ " + res.message, 'bot'); } 
            else { addMsg("❌ " + res.message, 'bot'); }
            document.getElementById('chat-body').scrollTop = document.getElementById('chat-body').scrollHeight;
        });
    }
</script>
</body>
</html>