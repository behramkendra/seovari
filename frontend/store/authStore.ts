import { create } from 'zustand';
import { persist } from 'zustand/middleware';
import { authAPI } from '@/lib/api';

interface User {
  id: number;
  name: string;
  email: string;
  role: string;
  credits: number;
  is_active: boolean;
  created_at: string;
  updated_at: string;
}

interface AuthState {
  user: User | null;
  token: string | null;
  isAuthenticated: boolean;
  isLoading: boolean;
  error: string | null;
}

interface AuthActions {
  login: (credentials: { email: string; password: string }) => Promise<void>;
  register: (userData: { name: string; email: string; password: string; password_confirmation: string }) => Promise<void>;
  logout: () => void;
  refreshUser: () => Promise<void>;
  clearError: () => void;
  setLoading: (loading: boolean) => void;
}

type AuthStore = AuthState & AuthActions;

export const useAuthStore = create<AuthStore>()(
  persist(
    (set, get) => ({
      // State
      user: null,
      token: null,
      isAuthenticated: false,
      isLoading: false,
      error: null,

      // Actions
      login: async (credentials) => {
        set({ isLoading: true, error: null });
        
        try {
          const response = await authAPI.login(credentials);
          const { user, token } = response.data.data;
          
          set({
            user,
            token,
            isAuthenticated: true,
            isLoading: false,
            error: null,
          });
          
          // Store token in localStorage for API requests
          localStorage.setItem('auth_token', token);
          
        } catch (error: any) {
          const errorMessage = error.response?.data?.message || 'Giriş yapılırken bir hata oluştu';
          set({
            error: errorMessage,
            isLoading: false,
            isAuthenticated: false,
            user: null,
            token: null,
          });
          throw error;
        }
      },

      register: async (userData) => {
        set({ isLoading: true, error: null });
        
        try {
          const response = await authAPI.register(userData);
          const { user, token } = response.data.data;
          
          set({
            user,
            token,
            isAuthenticated: true,
            isLoading: false,
            error: null,
          });
          
          // Store token in localStorage for API requests
          localStorage.setItem('auth_token', token);
          
        } catch (error: any) {
          const errorMessage = error.response?.data?.message || 'Kayıt olurken bir hata oluştu';
          set({
            error: errorMessage,
            isLoading: false,
            isAuthenticated: false,
            user: null,
            token: null,
          });
          throw error;
        }
      },

      logout: () => {
        // Call logout API
        authAPI.logout().catch(() => {
          // Ignore errors on logout
        });
        
        // Clear state
        set({
          user: null,
          token: null,
          isAuthenticated: false,
          isLoading: false,
          error: null,
        });
        
        // Clear localStorage
        localStorage.removeItem('auth_token');
        localStorage.removeItem('user');
      },

      refreshUser: async () => {
        const { token } = get();
        if (!token) return;
        
        set({ isLoading: true });
        
        try {
          const response = await authAPI.me();
          const { user } = response.data.data;
          
          set({
            user,
            isLoading: false,
            error: null,
          });
          
        } catch (error: any) {
          // If refresh fails, logout user
          get().logout();
        }
      },

      clearError: () => {
        set({ error: null });
      },

      setLoading: (loading: boolean) => {
        set({ isLoading: loading });
      },
    }),
    {
      name: 'auth-storage',
      partialize: (state) => ({
        user: state.user,
        token: state.token,
        isAuthenticated: state.isAuthenticated,
      }),
    }
  )
);

// Initialize auth state from localStorage on app start
if (typeof window !== 'undefined') {
  const token = localStorage.getItem('auth_token');
  const user = localStorage.getItem('user');
  
  if (token && user) {
    try {
      const parsedUser = JSON.parse(user);
      useAuthStore.setState({
        user: parsedUser,
        token,
        isAuthenticated: true,
      });
    } catch (error) {
      // Clear invalid data
      localStorage.removeItem('auth_token');
      localStorage.removeItem('user');
    }
  }
}

