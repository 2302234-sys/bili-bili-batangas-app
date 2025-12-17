import axios from 'axios';

// ⚠️ CHANGE THIS TO YOUR LAPTOP'S CURRENT IP ADDRESS
export const IP_ADDRESS = '192.168.224.130'; 

// Base URLs for API and Images
export const BASE_URL = `http://${IP_ADDRESS}/bilibili_final/php`; 
export const IMG_URL = `http://${IP_ADDRESS}/bilibili_final`; 

const api = axios.create({
    baseURL: BASE_URL,
    headers: {
        'Content-Type': 'multipart/form-data',
    },
    withCredentials: true 
});

export const loginUser = async (email, password, userType) => {
    const formData = new FormData();
    formData.append('email', email);
    formData.append('password', password);
    formData.append('userType', userType);
    try {
        const response = await api.post('/login.php', formData);
        return response.data;
    } catch (error) { throw error; }
};

export default api;