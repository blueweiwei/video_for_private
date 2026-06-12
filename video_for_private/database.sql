-- 数据库创建
CREATE DATABASE IF NOT EXISTS `video_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `video_db`;

-- 视频表
CREATE TABLE IF NOT EXISTS `videos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL COMMENT '视频标题',
  `description` TEXT COMMENT '视频描述',
  `url` VARCHAR(512) NOT NULL COMMENT '视频文件 URL',
  `thumbnail` VARCHAR(512) COMMENT '封面图片 URL',
  `channel` VARCHAR(100) COMMENT '频道名称',
  `duration` VARCHAR(20) COMMENT '视频时长',
  `views` INT DEFAULT 0 COMMENT '播放次数',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_created_at` (`created_at`),
  INDEX `idx_views` (`views`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='视频表';

-- 管理员表
CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) UNIQUE NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='管理员表';

-- 插入默认管理员账号 (用户名：admin, 密码：password)
INSERT INTO `admins` (`username`, `password`) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
