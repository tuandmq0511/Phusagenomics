<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Trang Video</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f9f9f9;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 1000px;
            margin: 50px auto;
            padding: 20px;
            background: #fff;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }

        .video-wrapper {
            position: relative;
            padding-bottom: 56.25%; /* Tỉ lệ 16:9 */
            height: 0;
            overflow: hidden;
        }

        .video-wrapper iframe {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
        }

        .video-title {
            font-size: 24px;
            font-weight: bold;
            margin-top: 20px;
        }

        .video-description {
            font-size: 16px;
            color: #555;
            margin-top: 10px;
        }

        @media (max-width: 768px) {
            .container {
                margin: 20px;
                padding: 10px;
            }

            .video-title {
                font-size: 20px;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="video-wrapper">
        <iframe 
            src="https://www.youtube.com/embed/rg_POog11WY?autoplay=0" 
            frameborder="0" 
            allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
            allowfullscreen>
        </iframe>
    </div>

    <!-- <div class="video-title">Medical Equipment Preparer Career Video</div>
    <div class="video-description">
        Video giới thiệu về công việc chuẩn bị thiết bị y tế trong bệnh viện và các cơ sở chăm sóc sức khỏe.
    </div> -->
</div>

</body>
</html>