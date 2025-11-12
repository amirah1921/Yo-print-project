<!DOCTYPE html>
<html>
<head>
    <title>Yo Print - File Upload</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="https://js.pusher.com/8.2/pusher.min.js"></script>
    <!-- <script src="{{ 'js/app.js' }}"></script> -->

    <script>
        // Pusher setup for real-time updates
        Pusher.logToConsole = true;
        const pusher = new Pusher("{{ config('broadcasting.connections.pusher.key') }}", {
            cluster: "{{ config('broadcasting.connections.pusher.options.cluster') }}",
        });

        const channel = pusher.subscribe('uploads');
        channel.bind('file.uploaded', function (data) {
            // Show alert for user who did the upload
            alert(`✅ File uploaded successfully: ${data.filename}. Processing started.`);
            // Trigger a refresh of the list immediately via the existing polling function
            fetchUploads(); 
        });

        // Add event listener for status updates (e.g., file.completed, file.failed)
        // This requires an additional broadcast in the ProcessCsvUpload job, but is the ideal way.
        channel.bind('file.completed', function (data) {
             alert(`🎉 Processing completed for: ${data.filename}`);
             fetchUploads();
        });
        
        channel.bind('file.failed', function (data) {
             alert(`❌ Processing failed for: ${data.filename}`);
             fetchUploads();
        });
</script>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f6f6f6;
            margin: 0;
            padding: 0;
        }
        .browser-bar {
            background: #ccc;
            padding: 6px 10px;
            display: flex;
            align-items: center;
        }
        .browser-bar button {
            margin-right: 6px;
            border: none;
            background: #eee;
            border-radius: 4px;
            width: 20px; height: 20px;
        }
        .url-bar {
            flex: 1;
            background: #fff;
            padding: 4px 8px;
            border-radius: 4px;
            margin: 0 10px;
        }
        .content {
            background: white;
            border: 1px solid #ddd;
            width: 90%;
            margin: 20px auto;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        .upload-box {
            border: 2px dashed #bbb;
            border-radius: 6px;
            padding: 40px;
            text-align: center;
            background: #fafafa;
            position: relative;
        }
        .upload-box:hover {
            background: #f0f0f0;
        }
        .upload-btn {
            position: absolute;
            right: 20px;
            top: 20px;
            background: #fff;
            border: 1px solid #444;
            padding: 6px 12px;
            cursor: pointer;
            font-weight: bold;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 30px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 10px;
        }
        th {
            background: #f0f0f0;
        }
        tbody tr:nth-child(odd) {
            background: #fafafa;
        }
    </style>
</head>
<body>
    <div class="content">
        @if(session('success'))
            <div style="padding: 10px; background: #d4edda; color: #155724; margin-bottom: 20px; border-radius: 4px;">
                {{ session('success') }}
            </div>
        @endif
        @if(session('info'))
            <div style="padding: 10px; background: #ffeeba; color: #856404; margin-bottom: 20px; border-radius: 4px;">
                {{ session('info') }}
            </div>
        @endif

        <div class="upload-box" id="drop-area">
            <p>Select file / Drag and drop</p>
            <form action="{{ url('/upload') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="file" id="file-input" name="csv_file" hidden required>
                <button type="submit" class="upload-btn">Upload File</button>
            </form>
        </div>

        <table id="upload-table">
            <thead>
                <tr>
                    <th>Time</th>
                    <th>File Name</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
               @foreach($uploads as $upload)
                <tr>
                    <td>
                        {{ $upload->created_at->format('y-m-d g:ia') }}<br>
                        ({{ $upload->created_at->diffForHumans() }})
                    </td>
                    <td>{{ $upload->file_name }}</td>
                    <td>
                        @if($upload->status == 'pending')
                            <span style="color: gray;">Pending</span>
                        @elseif($upload->status == 'processing')
                            <span style="color: blue;">Processing</span>
                        @elseif($upload->status == 'failed')
                            <span style="color: red;">Failed</span>
                        @elseif($upload->status == 'completed')
                            <span style="color: green;">Completed</span>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

<script>
    // Drag-and-drop functionality
    const dropArea = document.getElementById('drop-area');
    const fileInput = document.getElementById('file-input');
    const form = dropArea.querySelector('form');

    dropArea.addEventListener('click', () => fileInput.click());
    dropArea.addEventListener('dragover', e => {
        e.preventDefault();
        dropArea.style.backgroundColor = '#f0f0f0';
    });
    dropArea.addEventListener('dragleave', () => dropArea.style.backgroundColor = '#fafafa');
    dropArea.addEventListener('drop', e => {
        e.preventDefault();
        dropArea.style.backgroundColor = '#fafafa';
        fileInput.files = e.dataTransfer.files;
        // Optional: Auto-submit on drop
        // form.submit(); 
    });

    // Poll upload status (kept as a fallback/periodic update)
    async function fetchUploads() {
        try {
            // Use the new API route
            const response = await fetch('/api/uploads'); 
            const data = await response.json();

            const tbody = document.querySelector('#upload-table tbody');
            tbody.innerHTML = '';

            data.uploads.forEach(upload => {
                let statusColor;
                let statusText = upload.status;

                if (upload.status === 'Pending') { statusColor = 'gray'; }
                else if (upload.status === 'Processing') { statusColor = 'blue'; }
                else if (upload.status === 'Failed') { statusColor = 'red'; }
                else if (upload.status === 'Completed') { statusColor = 'green'; }
                
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${upload.uploaded_at}<br>(${upload.time_ago})</td>
                    <td>${upload.file_name}</td>
                    <td><span style="color: ${statusColor};">${statusText}</span></td>
                `;
                tbody.appendChild(tr);
            });
        } catch (err) {
            console.error('Error fetching uploads:', err);
        }
    }

    // Set polling interval (5 seconds) as a fallback/background refresh
    setInterval(fetchUploads, 5000); 

    // Fetch uploads on page load
    fetchUploads(); 
</script>
</body>
</html>