# Oren Video — Geist Design System UI 改造方案

> 基于 Vercel Geist 设计系统（Light 主题）重构 `index.html` 和 `admin.html` 界面

---

## 一、改造目标

| 维度 | 当前状态 | 改造后目标 |
|---|---|---|
| **视觉风格** | 杂乱模板风（Bootstrap + Fontello + 多套 CSS） | 极简、干净、Vercel 风格（Geist） |
| **排版** | 无统一层级，多种字体混用 | Geist Sans 统一字体，严格 heading/copy/label 层级 |
| **颜色** | 多色混杂 | Geist 灰度体系 + 蓝色 (#006bff) 强调色 |
| **间距** | Bootstrap 默认间距 | 4px 网格系统，宽松呼吸感 |
| **卡片** | 有边框阴影的 YouTube 风格 | 极简无边框，仅用 gray-alpha 区分层级 |
| **后台管理** | Ant Design 默认主题 | Ant Design + Geist 全局 token 覆盖 |

---

## 二、设计 Token 映射方案

### 2.1 CSS 变量（全局 `:root`）

```css
:root {
  /* Geist 语义色 */
  --geist-primary: #171717;
  --geist-secondary: #4d4d4d;
  --geist-tertiary: #006bff;
  --geist-neutral: #f2f2f2;
  --geist-background: #ffffff;
  --geist-background-secondary: #fafafa;

  /* Geist 灰度 */
  --geist-gray-100: #f2f2f2;
  --geist-gray-200: #ebebeb;
  --geist-gray-300: #e6e6e6;
  --geist-gray-400: #eaeaea;
  --geist-gray-500: #c9c9c9;
  --geist-gray-600: #a8a8a8;
  --geist-gray-700: #8f8f8f;
  --geist-gray-800: #7d7d7d;
  --geist-gray-900: #4d4d4d;
  --geist-gray-1000: #171717;

  /* Geist 透明度灰度 */
  --geist-gray-alpha-100: rgba(0,0,0,0.05);
  --geist-gray-alpha-200: rgba(0,0,0,0.08);
  --geist-gray-alpha-300: rgba(0,0,0,0.10);
  --geist-gray-alpha-400: rgba(0,0,0,0.08);
  --geist-gray-alpha-500: rgba(0,0,0,0.21);
  --geist-gray-alpha-600: rgba(0,0,0,0.24);
  --geist-gray-alpha-700: rgba(0,0,0,0.44);
  --geist-gray-alpha-800: rgba(0,0,0,0.51);
  --geist-gray-alpha-900: rgba(0,0,0,0.70);
  --geist-gray-alpha-1000: rgba(0,0,0,0.91);

  /* 间距系统（4px 网格） */
  --geist-space-1: 4px;
  --geist-space-2: 8px;
  --geist-space-3: 12px;
  --geist-space-4: 16px;
  --geist-space-6: 24px;
  --geist-space-8: 32px;
  --geist-space-12: 48px;
  --geist-space-16: 64px;
}
```

### 2.2 排版 Token

| CSS Class | Geist Token | 应用场景 |
|---|---|---|
| `.geist-h1` | heading-48 | 页面大标题（原 banner h2） |
| `.geist-h2` | heading-32 | 区块标题（"精选视频"） |
| `.geist-h3` | heading-24 | 视频卡片标题 |
| `.geist-h4` | heading-16 | 卡片描述文字 |
| `.geist-body` | copy-14 | 正文/时间戳 |
| `.geist-label` | label-14 | 表单标签（admin） |
| `.geist-button` | button-14 | 按钮文字 |
| `.geist-small` | label-12 | 辅助信息 |

---

## 三、`index.html` 改造方案

### 3.1 当前问题

1. **CSS 混乱**：引用了 8 个 CSS 文件（bootstrap、animate、flatpickr、fontello×3、style、responsive、color）
2. **布局臃肿**：Banner + 视频网格 + 服务特性 + 底部图标，模块过多
3. **视频卡片**：YouTube 风格（日期、频道名、验证图标等），信息过载
4. **配色杂乱**：各类色彩混用，无统一调性
5. **交互**：使用 jQuery 操作 DOM，渲染逻辑与展示逻辑耦合

### 3.2 改造后结构

```
┌─────────────────────────────────────────────────┐
│  [Navigation]  Oren Video           [查看全部]  │  ← 极简顶栏
├─────────────────────────────────────────────────┤
│                                                 │
│  一个分享快乐的平台                              │  ← geist-h1, centered
│  好朋友                                         │
│  ─────                                         │  ← 细分割线
│  视频来源 Blueweiwei                            │  ← geist-body, gray-600
│                                                 │
├─────────────────────────────────────────────────┤
│  精选视频                          ← geist-h2   │
│                                                 │
│  ┌──────┐ ┌──────┐ ┌──────┐ ┌──────┐          │
│  │ 封面 │ │ 封面 │ │ 封面 │ │ 封面 │          │  ← 圆角卡片
│  │ 标题 │ │ 标题 │ │ 标题 │ │ 标题 │          │  ← geist-h3
│  │ 时间 │ │ 时间 │ │ 时间 │ │ 时间 │          │  ← geist-body, gray-600
│  └──────┘ └──────┘ └──────┘ └──────┘          │
│                                                 │
│  [加载更多]                                      │  ← ghost button
│                                                 │
├─────────────────────────────────────────────────┤
│  Footer: © Oren Video                           │
└─────────────────────────────────────────────────┘
```

### 3.3 具体改动

| 项目 | 改动 |
|---|---|
| **CSS 依赖** | 移除 bootstrap/animate/fontello/flatpickr/style.css/responsive.css/color.css → 引入单个 `geist-index.css` |
| **Font** | 使用 Google Fonts 加载 `Geist Sans`（或 fallback Inter） |
| **导航** | 新增极简顶栏：左 Logo + 右"查看全部"链接 |
| **Banner** | 保留标题但改用 Geist 排版，加分割线，去掉多余装饰 |
| **视频卡片** | 重新设计：无边框卡片，hover 时轻微上浮阴影 `gray-alpha-300`，只保留封面+标题+时间 |
| **服务特性** | **完全移除**（4 个 sv1~sv4 图标区块），不符合 Geist 极简风格 |
| **底部图标** | **完全移除**（下载 SVG），替换为简洁 footer |
| **数据渲染** | 保持 axios + Supabase 逻辑不变，仅修改卡片 HTML 模板 |
| **响应式** | 用 CSS Grid 替代 Bootstrap grid，保持响应式 |

### 3.4 视频卡片样式（Geist 化）

```html
<div class="video-card">
  <a href="born/index.html?id=xxx" class="video-card__cover">
    <img src="thumb_url" alt="title" loading="lazy" />
  </a>
  <div class="video-card__body">
    <h3 class="geist-h3 video-card__title">
      <a href="born/index.html?id=xxx">视频标题</a>
    </h3>
    <span class="geist-body video-card__time">2024-01-01 14:30</span>
  </div>
</div>
```

---

## 四、`admin.html` 改造方案

### 4.1 当前问题

1. **Ant Design 默认主题**：蓝色默认色与 Geist 蓝色 (#006bff) 接近但不同
2. **布局简陋**：只有侧栏 + 表格 + 抽屉，无品牌感
3. **暗色侧栏**：Ant Design dark 主题侧栏（深色），与 Geist Light 主题冲突
4. **表格样式**：默认 Ant Design 表格样式，无自定义
5. **无品牌元素**：标题显示 "Document"，无 Logo 或品牌名

### 4.2 改造策略

**保留 Ant Design Vue 组件**（表格、抽屉、按钮、输入框），通过 CSS 变量覆盖 + Less 变量覆盖实现 Geist 主题化。

```
┌──────────────────────────────────────────────────────┐
│ [Logo] Oren Admin                    [用户头像]      │  ← Geist 顶栏
├──────────┬───────────────────────────────────────────┤
│          │  视频管理                                  │  ← geist-h2
│  Dashboard│                                          │
│  视频管理  │  [🔍 搜索...]            [+ 新增]       │  ← 搜索+按钮
│  设置     │                                          │
│          │  ┌──────────────────────────────────┐     │
│          │  │ 标题 │ 描述 │ 封面 │ 链接 │ 操作 │     │  ← Geist 表格
│          │  ├──────────────────────────────────┤     │
│          │  │ ...  │ ...  │ ...  │ ...  │ 修/删│     │
│          │  └──────────────────────────────────┘     │
│          │                                          │
└──────────┴───────────────────────────────────────────┘
```

### 4.3 具体改动

| 项目 | 改动 |
|---|---|
| **顶栏** | 移除原空 header，增加品牌顶栏（Oren Admin + 图标） |
| **侧栏** | 深色主题 → 浅色主题（`theme="light"`），使用 Geist gray-100 背景 |
| **全局颜色** | 通过 `<style>` 覆盖 Ant Design 的 Less 变量或使用 CSS 覆盖主要颜色为 `#006bff` |
| **表格** | 去除斑马纹，只保留行 hover，标签使用 Geist 字体 |
| **按钮** | 主按钮颜色改为 `#006bff`，圆角 6px |
| **Drawer** | 标题使用 geist-h3，表单标签使用 geist-label |
| **搜索框** | 接入搜索功能（对接 Supabase `?title=ilike.*keyword*`） |
| **Footer** | 移除 "Ant Design ©2021"，替换为 "Oren Admin ©2024" |

### 4.4 Ant Design 主题覆盖

在 `admin.html` 的 `<head>` 中添加 CSS 覆盖：

```css
/* Geist 主题覆盖 Ant Design */
:root {
  --ant-primary-color: #006bff;
  --ant-primary-color-hover: #0059ec;
  --ant-primary-color-active: #005ff2;
  --ant-btn-primary-bg: #006bff;
  --ant-btn-primary-border: #006bff;
  --ant-table-row-hover-bg: #fafafa;
  --ant-menu-item-active-bg: #f2f2f2;
}

/* 侧栏浅色主题 */
.ant-layout-sider {
  background: #fafafa !important;
  border-right: 1px solid #eaeaea;
}

/* 表格去除冗余装饰 */
.ant-table-thead > tr > th {
  background: #ffffff !important;
  border-bottom: 1px solid #eaeaea;
  font-weight: 500;
  color: #4d4d4d;
}
```

### 4.5 Drawer 与表单优化

| 表单字段 | 当前标签 | 改造后标签 | v-model 绑定 |
|---|---|---|---|
| 标题 | "网站标题" | "视频标题" | `ed.title` |
| 描述 | "站点详述" | "视频描述" | `ed.description` |
| 视频链接 | "站点URL" | "视频链接" | `ed.video_url` |
| 封面图 | "站点小图标" | "封面图片链接" | `ed.thumb_url` |

---

## 五、文件改造清单

| 文件 | 操作 | 说明 |
|---|---|---|
| `geist-index.css` | **新建** | index.html 的 Geist 主题样式（替代原 8 个 CSS） |
| `geist-admin.css` | **新建** | admin.html 的 Geist 主题覆盖样式 |
| `index.html` | **重写 HTML 结构** | 极简布局，移除服务区块，重新设计卡片 |
| `admin.html` | **修改布局 + 主题覆盖** | 替换 header/footer，覆盖 Ant Design 颜色 |

---

## 六、视觉效果对比

### 首页 (index.html)

| 元素 | 改造前 | 改造后 |
|---|---|---|
| 顶栏 | 无 | 纯白顶栏 + 品牌名 |
| Banner | 渐变/图片背景 | 纯文字 centered + 分割线 |
| 视频网格 | 带阴影卡片的 Bootstrap 列 | 无边框卡片，CSS Grid |
| 服务区块 | 4 个特性图标 | ❌ 移除 |
| 底部 | 黑色 SVG 下载图标 | 极简 footer |
| 字体 | 系统默认 + Fontello 图标 | Geist Sans |
| 卡片信息 | 标题+描述+频道名+验证图标+时间 | 标题+时间（极简） |

### 管理后台 (admin.html)

| 元素 | 改造前 | 改造后 |
|---|---|---|
| 顶栏 | 白色空 header | 品牌顶栏 "Oren Admin" |
| 侧栏 | 暗色 (#001529) | 浅灰 (#fafafa) |
| 主色 | Ant Design 蓝 (#1890ff) | Geist 蓝 (#006bff) |
| 表格 | 默认斑马纹 | 简洁风格，无斑马纹 |
| Footer | "Ant Design ©2021" | "Oren Admin ©2024" |
| 搜索 | 占位，无功能 | 对接 Supabase 模糊搜索 |
| Drawer | 默认样式 | Geist 化的表单和按钮 |

---

## 七、是否保留 Bootstrap？

**建议完全移除 Bootstrap**，改用 CSS Grid + Flexbox。
- 当前项目用了大量 Bootstrap 类（`col-lg-3`, `col-md-6`, `container`, `row` 等）
- 改造后只有视频卡片网格需要响应式，用 CSS Grid 即可实现
- 移除 Bootstrap 可减少约 150KB 的 CSS 加载

---

## 八、预处理步骤（执行顺序）

```
1. 创建 geist-index.css  ← 所有 Geist 变量 + index 样式
2. 创建 geist-admin.css  ← Ant Design 主题覆盖
3. 改造 index.html
   ├─ 替换 head 中的 CSS 引用
   ├─ 重写 HTML 结构（移除服务区块、底部图标）
   ├─ 修改视频卡片模板
   └─ 保留 axios 数据渲染逻辑不动
4. 改造 admin.html
   ├─ 添加 geist-admin.css
   ├─ 重写顶栏/侧栏/Footer
   ├─ 添加 CSS 变量覆盖
   ├─ 接入搜索功能
   └─ 保留 Vue 逻辑不动
```

---

**下一步**：如果方案没问题，我按顺序逐个文件实施改造。先改造 `index.html`，再改造 `admin.html`。