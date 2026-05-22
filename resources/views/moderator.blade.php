<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>AI Модератор комментариев</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 900px;
            margin: 0 auto;
        }
        
        .card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        
        h1 {
            color: #333;
            margin-bottom: 10px;
        }
        
        h2 {
            color: #555;
            margin-bottom: 15px;
            font-size: 20px;
        }
        
        .subtitle {
            color: #666;
            margin-bottom: 20px;
        }
        
        textarea {
            width: 100%;
            padding: 15px;
            font-size: 16px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            resize: vertical;
            font-family: inherit;
            transition: border-color 0.3s;
        }
        
        textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 25px;
            font-size: 16px;
            cursor: pointer;
            margin-top: 15px;
            transition: transform 0.2s;
        }
        
        button:hover {
            transform: scale(1.02);
        }
        
        button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        
        .result {
            margin-top: 20px;
            padding: 20px;
            background: #f8f9ff;
            border-radius: 12px;
            display: none;
        }
        
        .status {
            font-weight: bold;
            padding: 8px 16px;
            border-radius: 20px;
            display: inline-block;
            margin-bottom: 10px;
        }
        
        .status-ok {
            background: #d4edda;
            color: #155724;
        }
        
        .status-spam {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-toxic {
            background: #f8d7da;
            color: #721c24;
        }
        
        .status-needs_review {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .confidence {
            color: #666;
            font-size: 14px;
        }
        
        .history-item {
            border-bottom: 1px solid #eee;
            padding: 12px 0;
        }
        
        .history-item:last-child {
            border-bottom: none;
        }
        
        .history-time {
            font-size: 12px;
            color: #999;
        }
        
        .history-comment {
            margin-top: 8px;
            color: #555;
        }
        
        .empty {
            color: #999;
            text-align: center;
            padding: 20px;
        }
        
        .loading {
            text-align: center;
            padding: 20px;
        }
        
        .spinner {
            border: 3px solid #f3f3f3;
            border-top: 3px solid #667eea;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <h1>AI Модератор комментариев</h1>
            <p class="subtitle">Введите комментарий для проверки на спам, токсичность и нецензурную лексику</p>
            
            <textarea id="comment" rows="5" placeholder="Введите комментарий для проверки..."></textarea>
            <br>
            <button onclick="moderate()" id="submitBtn">🔬 Проверить</button>
            
            <div id="result" class="result">
                <div id="status"></div>
                <div id="confidence" class="confidence"></div>
            </div>
        </div>
        
        <div class="card">
            <h2>История проверок</h2>
            <div id="history">
                <div class="loading">Загрузка...</div>
            </div>
        </div>
    </div>
    
    <script>
        async function moderate() {
            const comment = document.getElementById('comment').value;
            if (!comment.trim()) {
                alert('Введите комментарий');
                return;
            }
            
            const btn = document.getElementById('submitBtn');
            btn.disabled = true;
            btn.textContent = 'Анализируем...';
            
            try {
                const response = await fetch('/api/moderate', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ comment })
                });
                
                const data = await response.json();
                
                const statusClass = `status-${data.status}`;
                const statusText = {
                    'ok': 'OK - безопасный комментарий',
                    'spam': 'SPAM - похоже на рекламу',
                    'toxic': 'TOXIC - оскорбительный комментарий',
                    'needs_review': 'NEEDS REVIEW - требует проверки'
                }[data.status] || data.status;
                
                document.getElementById('result').style.display = 'block';
                document.getElementById('status').innerHTML = `<div class="status ${statusClass}">${statusText}</div>`;
                document.getElementById('confidence').innerHTML = `Уверенность: ${Math.round(data.confidence * 100)}%`;
                
                loadHistory();
                
            } catch (error) {
                alert('Ошибка: ' + error.message);
            } finally {
                btn.disabled = false;
                btn.textContent = 'Проверить';
            }
        }
        
        async function loadHistory() {
            try {
                const response = await fetch('/api/history');
                const data = await response.json();
                
                if (data.length === 0) {
                    document.getElementById('history').innerHTML = '<div class="empty">Нет проверенных комментариев</div>';
                    return;
                }
                
                let html = '';
                for (const log of data) {
                    const statusClass = `status-${log.status}`;
                    const statusText = {
                        'ok': 'OK',
                        'spam': 'SPAM',
                        'toxic': 'TOXIC',
                        'needs_review': 'REVIEW'
                    }[log.status] || log.status;
                    
                    const date = new Date(log.created_at);
                    const timeAgo = getTimeAgo(date);
                    
                    html += `
                        <div class="history-item">
                            <div>
                                <span class="status ${statusClass}">${statusText}</span>
                                <span class="history-time">${timeAgo}</span>
                            </div>
                            <div class="history-comment">${escapeHtml(log.comment.substring(0, 150))}${log.comment.length > 150 ? '...' : ''}</div>
                        </div>
                    `;
                }
                
                document.getElementById('history').innerHTML = html;
                
            } catch (error) {
                document.getElementById('history').innerHTML = '<div class="empty">Ошибка загрузки истории</div>';
            }
        }
        
        function getTimeAgo(date) {
            const seconds = Math.floor((new Date() - date) / 1000);
            
            if (seconds < 60) return 'только что';
            const minutes = Math.floor(seconds / 60);
            if (minutes < 60) return `${minutes} мин назад`;
            const hours = Math.floor(minutes / 60);
            if (hours < 24) return `${hours} ч назад`;
            const days = Math.floor(hours / 24);
            return `${days} д назад`;
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        loadHistory();
    </script>
</body>
</html>