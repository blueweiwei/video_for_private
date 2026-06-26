# Oren Video — LeanCloud 迁移至 Supabase 方案

> **背景**：LeanCloud 共享版服务到期，使用 Supabase（开源 Firebase 替代品）作为新 BaaS。
> Supabase 基于 PostgreSQL，提供 REST API、JS SDK、实时订阅、Row Level Security 等能力。

---

## 一、迁移全景图

```
迁移前（LeanCloud）                         迁移后（Supabase）
┌─────────────────┐                      ┌──────────────────────┐
│  REST API       │    ──────────────▶    │  Supabase JS SDK     │
│  Axios 手动调用 │    ──────────────▶    │  supabase-js (CDN)   │
├─────────────────┤                      ├──────────────────────┤
│  Class: videolist│    ──────────────▶   │  Table: videos       │
│  objectId (str) │    ──────────────▶    │  id (uuid)           │
│  title, desc    │    ──────────────▶    │  title, description  │
│  url, img       │    ──────────────▶    │  video_url, thumb_url│
│  createdAt      │    ──────────────▶    │  created_at          │
└─────────────────┘                      └──────────────────────┘
```

### 涉及改造的文件（共 5 个）

| 文件 | 改造成本 | 说明 |
|---|---|---|
| `js/config.js` | ⭐ 低 | 替换配置信息 |
| `index.html` | ⭐⭐ 中 | 替换 API 调用 + 字段名映射 |
| `videoList.html` | ⭐⭐ 中 | 同上，逻辑完全一致 |
| `born/index.html` | ⭐⭐ 中 | 单条查询逻辑改造 |
| `admin.html` | ⭐⭐⭐ 高 | Vue 数据层整体替换 |

---

## 二、Supabase 项目初始化

### 2.1 创建 Supabase 项目

1. 打开 [supabase.com](https://supabase.com) → **New project**
2. 填写项目名称（如 `oren-video`）
3. 设置数据库密码（**务必保存好**）
4. 选择区域（推荐选 `Singapore`，离国内最近）
5. 等待初始化完成（约 2 分钟）

### 2.2 获取配置信息

初始化后在项目 Dashboard → **Settings → API** 中找到：

```
Supabase URL: https://xxxxx.supabase.co
anon public key: eyJhbGciOiJIUzI1NiIs...
service_role key: eyJhbGciOiJIUzI1NiIs...（仅后端使用，不可暴露前端）
```

> 前端使用 **anon key**，并启用 Row Level Security（RLS）保护数据安全。

---

## 三、数据库表设计

### 3.1 建表 SQL

在 Supabase Dashboard → **SQL Editor** 中执行：

```sql
-- 创建视频表（替代 LeanCloud 的 videolist class）
CREATE TABLE videos (
  id          UUID DEFAULT gen_random_uuid() PRIMARY KEY,
  title       TEXT NOT NULL,
  description TEXT DEFAULT '',
  video_url   TEXT NOT NULL,
  thumb_url   TEXT DEFAULT '',
  created_at  TIMESTAMPTZ DEFAULT NOW(),
  updated_at  TIMESTAMPTZ DEFAULT NOW()
);

-- 自动更新 updated_at 的触发器
CREATE OR REPLACE FUNCTION update_updated_at()
RETURNS TRIGGER AS $$
BEGIN
  NEW.updated_at = NOW();
  RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER set_updated_at
  BEFORE UPDATE ON videos
  FOR EACH ROW EXECUTE FUNCTION update_updated_at();

-- 开启 RLS（Row Level Security）
ALTER TABLE videos ENABLE ROW LEVEL SECURITY;

-- RLS 策略：允许所有人读取
CREATE POLICY "允许公开读取" ON videos
  FOR SELECT USING (true);

-- RLS 策略：仅允许通过 anon key 进行写入（或后续接入认证后限制为管理员）
CREATE POLICY "允许匿名写入" ON videos
  FOR INSERT WITH CHECK (true);

CREATE POLICY "允许匿名更新" ON videos
  FOR UPDATE USING (true);

CREATE POLICY "允许匿名删除" ON videos
  FOR DELETE USING (true);
```

> **安全提示**：上述 RLS 策略完全开放（与当前 LeanCloud 行为一致）。如需加强安全，后续可接入 Supabase Auth，将 `INSERT/UPDATE/DELETE` 策略限定为 `auth.role() = 'authenticated'`。

### 3.2 字段映射对照

| LeanCloud（旧） | Supabase（新） | 类型 | 说明 |
|---|---|---|---|
| `objectId` | `id` | UUID | 主键，自动生成 |
| `title` | `title` | TEXT | 视频标题 |
| `desc` | `description` | TEXT | 视频描述 |
| `url` | `video_url` | TEXT | 视频源地址 |
| `img` | `thumb_url` | TEXT | 封面缩略图 |
| `createdAt` | `created_at` | TIMESTAMPTZ | 创建时间 |
| `updatedAt` | `updated_at` | TIMESTAMPTZ | 更新时间（自动维护） |

---

## 四、前端代码改造方案

### 4.1 第一层：配置层 `js/config.js`

```javascript
// ===== 旧版 LeanCloud 配置 =====
// const appId = "wmdSidA8Q99kx0i9rO2yk1qy-gzGzoHsz";
// const appKey = "fgiyvxFkBIHuXk7r4AylwUti";
// const serverURL = "https://wmdsida8.lc-cn-n1-shared.com/1.1/classes/videolist";
// headers={ 'X-LC-Id': appId, 'X-LC-key': appKey, 'content-type': 'application/json' };

// ===== 新版 Supabase 配置 =====
const SUPABASE_URL = 'https://你的项目ID.supabase.co';
const SUPABASE_ANON_KEY = '你的anon公钥';

// 手动构造 Supabase REST 客户端（因项目无打包工具，使用 REST API）
// 或使用 CDN 加载 supabase-js UMD 版本（详见 4.1.1 备选方案）
const supabaseRest = {
  // 通用请求头
  headers: {
    'apikey': SUPABASE_ANON_KEY,
    'Authorization': `Bearer ${SUPABASE_ANON_KEY}`,
    'Content-Type': 'application/json',
    'Prefer': 'return=representation'  // 让 POST/PUT 返回完整记录
  },
  // REST 基础 URL
  baseUrl: `${SUPABASE_URL}/rest/v1/videos`
};
```

#### 4.1.1 备选方案：使用 Supabase JS SDK（CDN）

在 HTML 中引入：

```html
<script src="https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2/dist/umd/supabase.min.js"></script>
```

`config.js` 对应改为：

```javascript
const SUPABASE_URL = 'https://你的项目ID.supabase.co';
const SUPABASE_ANON_KEY = '你的anon公钥';
const supabase = supabase.createClient(SUPABASE_URL, SUPABASE_ANON_KEY);
```

> **推荐使用 SDK 方案**，代码更简洁、有类型校验、自动处理分页和错误。
> 以下改造方案均基于 **Supabase JS SDK + CDN**。

---

### 4.2 第二层：前台页面改造

#### 4.2.1 `index.html`（首页）

**改动点**：
1. 在 `<head>` 中引入 supabase JS SDK CDN，**移除 axios**
2. 替换 `config.js` 引用的旧配置
3. 改写 `objectId` → `id`，`createdAt` → `created_at`
4. 链接参数改为 `born/index.html?id=xxx`

```html
<!-- 替换前 -->
<script src="js/axios.min.js"></script>
<script src="js/config.js"></script>

<!-- 替换后 -->
<script src="https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2/dist/umd/supabase.min.js"></script>
<script src="js/config.js"></script>
```

**数据查询代码改造**：

```javascript
// ===== 旧版（LeanCloud + Axios） =====
// axios({
//   method:'GET',
//   url: serverURL+'?order=-createdAt&limit=8',
//   headers:headers
// }).then(res =>{
//   req=res.data.results
//   // ...
// })

// ===== 新版（Supabase SDK） =====
async function loadVideos() {
  const { data: videos, error } = await supabase
    .from('videos')
    .select('*')
    .order('created_at', { ascending: false })
    .limit(8);

  if (error) {
    console.error('加载视频失败:', error);
    return;
  }

  HtmlStr = "";
  for (var i = 0; i < videos.length; i++) {
    var v = videos[i];
    HtmlStr += "<div class='col-lg-3 col-md-6 col-sm-6 col-6 full_wdth'>" +
      "<div class='videoo'><div class='vid_thumbainl'>" +
      "<a target='_black' href='born/index.html?id=" + v.id + "' title=''>" +
      "<img src='" + v.thumb_url + "' alt=''>" +
      "<span class='watch_later'><i class='icon-watch_later_fill'></i></span>" +
      "</a></div><div class='video_info'>" +
      "<h3><a target='_black' href='born?id=" + v.id + "' title=''>" + v.title + "</a></h3>" +
      "<h4><a target='_black' href='born/index.html?id=" + v.id + "' title=''>" + v.description +
      "</a> <span class='verify_ic'><i class='icon-tick'></i></span></h4>" +
      "<span><small class='posted_dt'>" + timedesc(v.created_at) + "</small></span>" +
      "</div></div></div>";
  }
  document.getElementById("videolist").innerHTML = HtmlStr;
}

loadVideos();
```

#### 4.2.2 `videoList.html`（全部视频列表）

改动与 `index.html` 几乎完全一致，唯一区别是不加 `.limit()`：

```javascript
const { data: videos, error } = await supabase
  .from('videos')
  .select('*')
  .order('created_at', { ascending: false });
```

#### 4.2.3 `born/index.html`（视频播放页）

**URL 传参调整**：从 `born/index.html?{objectId}` → `born/index.html?id={id}`

**数据查询改造**：

```javascript
// ===== 旧版 =====
// function get_id(){
//     url=window.location.href
//     url=url.split('?')[1]
//     return url
// }
// axios.get(serverURL + '/' + get_id(), {headers:headers}).then(...)

// ===== 新版 =====
function get_id() {
  var params = new URLSearchParams(window.location.search);
  return params.get('id');
}

async function loadVideo() {
  var videoId = get_id();
  if (!videoId) return;

  const { data: video, error } = await supabase
    .from('videos')
    .select('*')
    .eq('id', videoId)
    .single();

  if (error) {
    console.error('加载视频失败:', error);
    return;
  }

  HtmlStr = '<video id="my-video" class="video-js" controls preload="auto" ' +
    'width="640" height="264" poster="' + video.thumb_url + '" data-setup="">' +
    '<source src="' + video.video_url + '" type="video/mp4" />' +
    '<source src="' + video.video_url + '" type="video/webm" />' +
    '</video>';
  document.querySelector(".vid-pr").innerHTML = HtmlStr;
}

loadVideo();
```

---

### 4.3 第三层：管理后台 `admin.html` 改造（核心）

#### 4.3.1 修改点概览

| 模块 | 旧（LeanCloud） | 新（Supabase） |
|---|---|---|
| HTTP 库 | axios | Supabase JS SDK |
| 数据模型字段 | objectId, title, desc, url, img | id, title, description, video_url, thumb_url |
| 数据表绑定 | `this.formdata` 数组 | 同左，字段名映射 |
| 新增 | `POST serverURL` | `supabase.from('videos').insert({...})` |
| 更新 | `PUT serverURL/{objectId}` | `supabase.from('videos').update({...}).eq('id', id)` |
| 删除 | `DELETE serverURL/{objectId}` | `supabase.from('videos').delete().eq('id', id)` |
| 查询 | `GET serverURL?order=-createdAt` | `supabase.from('videos').select('*').order('created_at')` |

#### 4.3.2 改造后的完整 Vue 代码

```html
<!-- 在 head 中替换依赖 -->
<script src="https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2/dist/umd/supabase.min.js"></script>
<script src="js/config.js"></script>
<!-- 移除 axios -->
<!-- <script src="js/axios.min.js"></script> -->
```

**Vue data 属性调整**：

```javascript
data: {
  columns: [
    { title: '标题', width: 100, dataIndex: 'title', key: 'title', fixed: 'left' },
    { title: '视频描述', width: 200, dataIndex: 'description', key: 'description' },
    { title: '视频背景图', width: 100, dataIndex: 'thumb_url', key: 'thumb_url' },
    { title: '视频链接', dataIndex: 'video_url', key: 'video_url' },
    {
      title: '编辑',
      key: 'operation',
      fixed: 'right',
      width: 140,
      scopedSlots: { customRender: 'action' },
    },
  ],
  dr: {
    title: "",
    description: "",
    video_url: "",
    thumb_url: ""
  },
  ed: {
    id: "",         // 注意：objectId → id
    title: "",
    description: "",
    video_url: "",
    thumb_url: ""
  },
  tableConfig: { pageNum: 1 },
  visible: false,
  addSite: false,
  formdata: [],
}
```

**Drawer 表单标签也需同步更新**：

```html
<!-- 编辑抽屉 -->
<a-form-item label="网站标题">
  <a-input placeholder="请输入视频标题" v-model="ed.title" />
</a-form-item>
<a-form-item label="站点详述">
  <a-input placeholder="请输入站点详述" v-model="ed.description" />
</a-form-item>
<a-form-item label="站点URL">
  <a-input placeholder="请输入站点URL" v-model="ed.video_url" />
</a-form-item>
<a-form-item label="站点小图标">
  <a-input placeholder="请输入站点图标URL" v-model="ed.thumb_url" />
</a-form-item>

<!-- 新增抽屉同理，v-model 绑定从 dr.title/dr.desc/dr.url/dr.img -->
<!-- 改为 dr.title/dr.description/dr.video_url/dr.thumb_url -->
```

**Vue methods 改造**：

```javascript
methods: {
  // ===== 新增 =====
  async addData() {
    const { data, error } = await supabase
      .from('videos')
      .insert([
        {
          title: this.dr.title,
          description: this.dr.description,
          video_url: this.dr.video_url,
          thumb_url: this.dr.thumb_url
        }
      ]);

    if (error) {
      this.$message.error("新增失败: " + error.message);
      console.error(error);
    } else {
      this.$message.success("新增成功!");
      this.getData();
    }
  },

  // ===== 编辑（打开抽屉回填） =====
  edit(index) {
    var realIndex = index + (this.tableConfig.pageNum - 1) * 5;
    var item = this.formdata[realIndex];
    this.ed = {
      id: item.id,
      title: item.title,
      description: item.description,
      video_url: item.video_url,
      thumb_url: item.thumb_url
    };
    this.visible = true;
  },

  // ===== 提交更新 =====
  async subEdit(id) {
    const { data, error } = await supabase
      .from('videos')
      .update({
        title: this.ed.title,
        description: this.ed.description,
        video_url: this.ed.video_url,
        thumb_url: this.ed.thumb_url
      })
      .eq('id', id);

    if (error) {
      this.$message.error("更新失败: " + error.message);
    } else {
      this.$message.success("更新成功!");
    }
    this.visible = false;
    this.getData();
  },

  // ===== 删除 =====
  async remove(index) {
    var realIndex = index + (this.tableConfig.pageNum - 1) * 5;
    var targetId = this.formdata[realIndex].id;

    const { error } = await supabase
      .from('videos')
      .delete()
      .eq('id', targetId);

    if (error) {
      this.$message.error("删除失败: " + error.message);
    } else {
      // 同步移除本地数据
      this.formdata.splice(realIndex, 1);
      this.$message.success("删除成功!");
    }
  },

  // ===== 查询全部 =====
  async getData() {
    const { data: videos, error } = await supabase
      .from('videos')
      .select('*')
      .order('created_at', { ascending: false });

    if (error) {
      console.error('查询失败:', error);
      this.$message.error("数据加载失败");
      return;
    }
    this.formdata = videos || [];
  },

  // ===== 抽屉开关 =====
  addDrawer() { this.addSite = true; },
  showDrawer() { this.visible = true; },
  onClose() {
    this.visible = false;
    this.addSite = false;
  }
}
```

---

## 五、数据迁移步骤

### 5.1 从 LeanCloud 导出数据

LeanCloud 控制台 → **数据存储** → **videolist** → **导出**

- 导出格式选择 **JSON**（推荐）或 CSV
- 如选择 CSV，需注意字段逗号转义

### 5.2 数据清洗（字段映射）

编写一个简单的 Node.js 脚本进行字段映射：

```javascript
// migrate.js — 在本地运行一次，将 LeanCloud JSON 转为 Supabase 格式
const fs = require('fs');

const leanData = JSON.parse(fs.readFileSync('leancloud_export.json', 'utf8'));
// LeanCloud 导出格式通常是 { results: [...] } 或直接数组

const records = leanData.results || leanData;

const supabaseData = records.map(item => ({
  id: item.objectId,           // 保留原 ID 或让 Supabase 重新生成
  title: item.title,
  description: item.desc || '',
  video_url: item.url || '',
  thumb_url: item.img || '',
  created_at: item.createdAt,
  updated_at: item.updatedAt
}));

fs.writeFileSync('supabase_import.json', JSON.stringify(supabaseData, null, 2));
console.log(`转换完成，共 ${supabaseData.length} 条记录`);
```

### 5.3 导入到 Supabase

**方式一：SQL Editor 直接导入（推荐）**

在 Supabase Dashboard → **SQL Editor** 中执行：

```sql
-- 先创建表（参见第三章）
-- 然后通过 Dashboard 的 Table Editor → Insert 批量粘贴 JSON

-- 或使用 SQL INSERT：
-- （将转换后的数据逐条 INSERT，或使用 pgadmin 导入）
```

**方式二：使用 Supabase Dashboard 导入**

1. 进入 **Table Editor** → **videos** 表
2. 点击 **Insert** → **Import data from CSV**
3. 选择清洗后的 CSV 文件导入

**方式三：通过 REST API 批量导入（用于大量数据）**

```bash
curl -X POST 'https://你的项目.supabase.co/rest/v1/videos' \
  -H "apikey: $SUPABASE_SERVICE_KEY" \
  -H "Authorization: Bearer $SUPABASE_SERVICE_KEY" \
  -H "Content-Type: application/json" \
  -H "Prefer: resolution=merge-duplicates" \
  -d @supabase_import.json
```

> **注意**：批量写入建议使用 `service_role key`（在 Dashboard → Settings → API 中获取），该密钥**仅用于后端或一次性迁移脚本**，不可暴露在前端。

---

## 六、URL 兼容性处理

### 6.1 旧链接兼容

如果已有用户分享了带 `?objectId=xxx` 的链接，可在 `born/index.html` 中做兼容：

```javascript
function getVideoId() {
  var params = new URLSearchParams(window.location.search);

  // 优先取新的 id 参数
  var id = params.get('id');
  if (id) return id;

  // 兼容旧的 objectId / 无参数名直接传值
  // 旧格式: born/index.html?abc123
  // 新格式: born/index.html?id=abc123
  var legacy = params.get('objectId');
  if (legacy) return legacy;

  // 尝试将整个 query string 作为 ID（兼容旧格式 born/index.html?{objectId}）
  // 但必须是 UUID 格式才作数（Supabase id 是 UUID）
  var raw = window.location.search.substring(1); // 去掉 '?'
  if (raw && raw.indexOf('=') === -1) {
    return raw;  // 没有参数名的纯值
  }

  return null;
}
```

> 请注意：如果旧链接使用了 LeanCloud 的 string 类型 `objectId`，而新表使用 UUID，则旧链接无法直接兼容。解决方案：
> - 迁移时保留原 `objectId` 值作为 UUID（将 string 映射到 UUID 字段 PostgreSQL 会自动处理格式）
> - 或者在 `videos` 表中额外增加一列 `legacy_id TEXT` 来存储旧 ID，查询时优先匹配 `id`，兜底匹配 `legacy_id`

---

## 七、迁移验证清单

| 序号 | 验证项 | 预期结果 |
|---|---|---|
| 1 | 首页加载 | 显示 8 个视频卡片，封面图、标题、时间正确 |
| 2 | 全部视频页 | 显示所有视频，分页正常 |
| 3 | 视频播放页 | 点击卡片跳转正确，视频可播放，封面图显示 |
| 4 | 管理后台 - 查询 | 表格数据完整展示，字段正确 |
| 5 | 管理后台 - 新增 | Drawer 提交后列表刷新，新数据出现 |
| 6 | 管理后台 - 编辑 | 修改字段后更新成功 |
| 7 | 管理后台 - 删除 | 删除后列表刷新，数据消失 |
| 8 | 旧链接兼容 | 老链接能跳转到对应视频（需实现兼容逻辑） |
| 9 | 响应速度 | Supabase 亚太节点延迟可接受 |

---

## 八、可能遇到的问题与解决方案

| 问题 | 原因 | 解决方案 |
|---|---|---|
| **CORS 错误** | 前端域名未在白名单 | Supabase Dashboard → Authentication → Settings → 添加前端域名 |
| **UUID 格式不兼容** | LeanCloud string ID 非 UUID | 迁移时加 `legacy_id` 字段，或让 Supabase 重新生成 UUID |
| **Supabase 免费版限制** | 免费项目有行数/带宽限制 | Supabase Free Plan 支持 500MB 数据库、2GB 带宽，个人视频站足够 |
| **CDN 加载失败** | unpkg/CDN 被墙 | 使用国内镜像或下载 supabase-js 到本地 `js/` 目录 |
| **RLS 策略导致 401** | 未正确设置 RLS | 确保 SELECT 策略允许匿名访问 |

---

## 九、改造时间预估

| 阶段 | 内容 | 预估时长 |
|---|---|---|
| 准备工作 | 创建 Supabase 项目、建表、获取密钥 | 30 分钟 |
| 数据迁移 | 导出 LeanCloud → 清洗 → 导入 Supabase | 30 分钟 |
| 代码改造 - config.js | 替换配置信息 | 5 分钟 |
| 代码改造 - index.html | 替换查询逻辑 + 字段映射 | 15 分钟 |
| 代码改造 - videoList.html | 同上 | 10 分钟 |
| 代码改造 - born/index.html | 替换单条查询 | 15 分钟 |
| 代码改造 - admin.html | 替换全部 CRUD 方法 | 30 分钟 |
| 测试验证 | 逐页验证功能 | 30 分钟 |
| **总计** | | **约 2.5 小时** |

---

## 十、回滚方案

如迁移后出现问题，可快速回滚：

1. **保留原文件备份**：`config.js` 中注释掉 Supabase 配置，取消注释 LeanCloud 配置即可
2. **LeanCloud 数据保留**：LeanCloud 到期后只禁止写入，数据仍可读一段时间，建议迁移完成前不要删除 LeanCloud 数据
3. **双写策略（可选）**：改造期间可同时在 admin.html 中同时写入 LeanCloud 和 Supabase，确保数据不丢失