// =====================================================
// Supabase 配置（修改此处即可更换后端）
// =====================================================
const SUPABASE_CONFIG = {
  url: "https://spb-zlj6z3uxfz4cpqth.supabase.opentrust.net",
  anonKey: "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJyb2xlIjoiYW5vbiIsInJlZiI6InNwYi16bGo2ejN1eGZ6NGNwcXRoIiwiaXNzIjoic3VwYWJhc2UiLCJpYXQiOjE3ODI0NjU4NzEsImV4cCI6MjA5ODA0MTg3MX0.TcvB6epJafwyL_ucryc80aE7o7ExcIeU2O61uQBfp0w"
};

// =====================================================
// 以下为自动生成的 REST API 配置，无需手动修改
// =====================================================

// Supabase REST API 通用请求头
const supabaseHeaders = {
  'apikey': SUPABASE_CONFIG.anonKey,
  'Authorization': `Bearer ${SUPABASE_CONFIG.anonKey}`,
  'Content-Type': 'application/json',
  'Prefer': 'return=representation'
};

// videos 表 REST 端点
const VIDEOS_URL = SUPABASE_CONFIG.url + "/rest/v1/videos";

// 导出以便其他页面使用（如需）
const SUPABASE_URL = SUPABASE_CONFIG.url;
const SUPABASE_KEY = SUPABASE_CONFIG.anonKey;