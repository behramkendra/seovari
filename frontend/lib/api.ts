import axios from 'axios';

const API_BASE_URL = process.env.NEXT_PUBLIC_API_URL || 'http://localhost:8000/api';

// Create axios instance
const api = axios.create({
  baseURL: API_BASE_URL,
  timeout: 30000,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
});

// Request interceptor to add auth token
api.interceptors.request.use(
  (config) => {
    const token = localStorage.getItem('auth_token');
    if (token) {
      config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
  },
  (error) => {
    return Promise.reject(error);
  }
);

// Response interceptor to handle errors
api.interceptors.response.use(
  (response) => {
    return response;
  },
  (error) => {
    if (error.response?.status === 401) {
      // Token expired or invalid
      localStorage.removeItem('auth_token');
      localStorage.removeItem('user');
      window.location.href = '/login';
    }
    return Promise.reject(error);
  }
);

// Auth API
export const authAPI = {
  login: (credentials: { email: string; password: string }) =>
    api.post('/login', credentials),
  
  register: (userData: { name: string; email: string; password: string; password_confirmation: string }) =>
    api.post('/register', userData),
  
  logout: () =>
    api.post('/logout'),
  
  me: () =>
    api.get('/me'),
  
  refresh: () =>
    api.post('/refresh'),
};

// Projects API
export const projectsAPI = {
  getAll: (params?: any) =>
    api.get('/projects', { params }),
  
  getById: (id: string) =>
    api.get(`/projects/${id}`),
  
  create: (data: any) =>
    api.post('/projects', data),
  
  update: (id: string, data: any) =>
    api.put(`/projects/${id}`, data),
  
  delete: (id: string) =>
    api.delete(`/projects/${id}`),
  
  getStats: (id: string) =>
    api.get(`/projects/${id}/stats`),
};

// Keywords API
export const keywordsAPI = {
  getByProject: (projectId: string, params?: any) =>
    api.get(`/projects/${projectId}/keywords`, { params }),
  
  getById: (id: string) =>
    api.get(`/keywords/${id}`),
  
  create: (projectId: string, data: any) =>
    api.post(`/projects/${projectId}/keywords`, data),
  
  update: (id: string, data: any) =>
    api.put(`/keywords/${id}`, data),
  
  delete: (id: string) =>
    api.delete(`/keywords/${id}`),
  
  checkRank: (id: string) =>
    api.post(`/keywords/${id}/check-rank`),
  
  bulkCheckRank: (projectId: string, keywordIds: string[]) =>
    api.post(`/projects/${projectId}/keywords/bulk-check-rank`, { keyword_ids: keywordIds }),
};

// SEO Reports API
export const seoReportsAPI = {
  getByProject: (projectId: string, params?: any) =>
    api.get(`/projects/${projectId}/seo-reports`, { params }),
  
  getById: (id: string) =>
    api.get(`/seo-reports/${id}`),
  
  analyze: (projectId: string, data: { url: string }) =>
    api.post(`/projects/${projectId}/analyze`, data),
  
  delete: (id: string) =>
    api.delete(`/seo-reports/${id}`),
  
  getAnalysisDetails: (id: string, type: string) =>
    api.get(`/seo-reports/${id}/analysis/${type}`),
  
  getSummary: (projectId: string) =>
    api.get(`/projects/${projectId}/seo-summary`),
};

// Alerts API
export const alertsAPI = {
  getAll: (params?: any) =>
    api.get('/alerts', { params }),
  
  getUnreadCount: () =>
    api.get('/alerts/unread-count'),
  
  markAsRead: (id: string) =>
    api.post(`/alerts/${id}/mark-as-read`),
  
  markAllAsRead: () =>
    api.post('/alerts/mark-all-as-read'),
  
  delete: (id: string) =>
    api.delete(`/alerts/${id}`),
  
  getByType: (type: string, params?: any) =>
    api.get(`/alerts/type/${type}`, { params }),
  
  getStats: () =>
    api.get('/alerts/stats'),
};

// Export API
export const exportAPI = {
  exportSeoReportPdf: (reportId: string) =>
    api.post(`/export/reports/${reportId}/pdf`),
  
  exportSeoReportExcel: (reportId: string) =>
    api.post(`/export/reports/${reportId}/excel`),
  
  exportKeywordsPdf: (projectId: string) =>
    api.post(`/export/projects/${projectId}/keywords/pdf`),
  
  exportKeywordsExcel: (projectId: string) =>
    api.post(`/export/projects/${projectId}/keywords/excel`),
  
  exportProjectSummaryPdf: (projectId: string) =>
    api.post(`/export/projects/${projectId}/summary/pdf`),
  
  exportProjectSummaryExcel: (projectId: string) =>
    api.post(`/export/projects/${projectId}/summary/excel`),
  
  download: (filename: string) =>
    api.get(`/download/${filename}`, { responseType: 'blob' }),
};

// Health check
export const healthAPI = {
  check: () =>
    api.get('/health'),
};

export default api;

