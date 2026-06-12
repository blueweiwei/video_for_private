// 视频数据 - 从 MySQL 数据库 API 加载
// 注意：此文件现在仅作为数据容器，实际数据从 API 加载
const videoData = [];

// 格式化时间函数
function timedesc(now) {
  return moment(now).format('YYYY-MM-DD HH:mm')
}

// 加载数据函数（供页面使用）
function loadVideoData(callback) {
  if (typeof axios !== 'undefined') {
    axios.get('/api/videos.php?order=-createdAt')
      .then(res => {
        const videos = res.data.results || [];
        // 复制数据到 videoData
        videoData.length = 0;
        videoData.push(...videos);
        if (typeof callback === 'function') {
          callback(videos);
        }
      })
      .catch(err => {
        console.error('加载视频数据失败:', err);
        if (typeof callback === 'function') {
          callback([]);
        }
      });
  } else if (typeof fetch !== 'undefined') {
    fetch('/api/videos.php?order=-createdAt')
      .then(res => res.json())
      .then(data => {
        const videos = data.results || [];
        videoData.length = 0;
        videoData.push(...videos);
        if (typeof callback === 'function') {
          callback(videos);
        }
      })
      .catch(err => {
        console.error('加载视频数据失败:', err);
        if (typeof callback === 'function') {
          callback([]);
        }
      });
  } else {
    console.error('找不到 HTTP 客户端 (axios 或 fetch)');
    if (typeof callback === 'function') {
      callback([]);
    }
  }
}
