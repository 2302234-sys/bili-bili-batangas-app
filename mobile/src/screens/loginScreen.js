import React, { useState } from 'react';
import { View, Text, TextInput, TouchableOpacity, StyleSheet, Alert, ImageBackground, Image } from 'react-native';
import api, { IMG_URL } from '../services/api';

const LoginScreen = ({ navigation }) => {
    const [email, setEmail] = useState('');
    const [password, setPassword] = useState('');
    const [loading, setLoading] = useState(false);

    const handleLogin = async () => {
        if (!email || !password) return Alert.alert("Error", "Please fill in all fields");
        setLoading(true);

        try {
            const formData = new FormData();
            formData.append('email', email);
            formData.append('password', password);

            const res = await api.post('/login.php', formData, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            
            const data = res.data;
            console.log("LOGIN RESPONSE:", data);

            if (data.success) {
                // 1. SAFETY CHECK: Ensure Profile is Complete (Step 2 Check)
                try {
                    const userRes = await api.get('/get_current_user.php');
                    if (userRes.data.success) {
                        const user = userRes.data.user;
                        const type = (userRes.data.type || data.user_type || '').toLowerCase(); 

                        if (type === 'vendor' && (!user.permit_no || user.stall_name.includes('Pending'))) {
                            navigation.replace('VendorRegistrationScreen');
                            return;
                        }
                        if (type === 'rider' && (!user.vehicle_plate || user.vehicle_plate === 'Pending')) {
                            navigation.replace('RiderRegistrationScreen');
                            return;
                        }
                    }
                } catch (e) { console.log("Profile check failed:", e); }

                // 2. SMART REDIRECT LOGIC
                const redirect = data.redirect || '';

                if (redirect.includes('customer_dash')) {
                    navigation.replace('CustomerDashboard');
                } else if (redirect.includes('vdashboard')) {
                    navigation.replace('VendorDashboard');
                } else if (redirect.includes('rdashboard') || redirect.includes('r_dash')) {
                    navigation.replace('RiderDashboard');
                } else if (redirect.includes('pending') || redirect.includes('wait')) {
                    navigation.replace('PendingScreen');
                } else {
                    // Fallback based on user type
                    if (data.user_type === 'vendor') navigation.replace('VendorDashboard');
                    else if (data.user_type === 'rider') navigation.replace('RiderDashboard');
                    else navigation.replace('CustomerDashboard');
                }
            } else {
                Alert.alert("Login Failed", data.message);
            }
        } catch (error) {
            Alert.alert("Error", "Could not connect to server");
        } finally {
            setLoading(false);
        }
    };

    return (
        <ImageBackground source={{ uri: `${IMG_URL}/pics/login.png` }} style={styles.background} resizeMode="cover">
            <View style={styles.overlay}>
                <Image source={{ uri: `${IMG_URL}/pics/homelogo.png` }} style={styles.logo} />
                <View style={styles.card}>
                    <Text style={styles.title}>Welcome Back!</Text>
                    <TextInput style={styles.input} placeholder="Email Address" value={email} onChangeText={setEmail} autoCapitalize="none" keyboardType="email-address" />
                    <TextInput style={styles.input} placeholder="Password" value={password} onChangeText={setPassword} secureTextEntry />
                    <TouchableOpacity style={styles.btn} onPress={handleLogin} disabled={loading}>
                        <Text style={styles.btnText}>{loading ? 'LOGGING IN...' : 'LOGIN'}</Text>
                    </TouchableOpacity>
                    <TouchableOpacity onPress={() => navigation.navigate('Register')}>
                        <Text style={styles.link}>New here? Create your account</Text>
                    </TouchableOpacity>
                </View>
            </View>
        </ImageBackground>
    );
};

const styles = StyleSheet.create({
    background: { flex: 1 },
    overlay: { flex: 1, backgroundColor: 'rgba(0,0,0,0.3)', justifyContent: 'center', alignItems: 'center' },
    logo: { width: 250, height: 100, resizeMode: 'contain', marginBottom: 20 },
    card: { width: '85%', backgroundColor: 'white', padding: 30, borderRadius: 20, alignItems: 'center', elevation: 5 },
    title: { fontSize: 22, fontWeight: 'bold', color: '#76944C', marginBottom: 20 },
    input: { width: '100%', borderWidth: 1, borderColor: '#DDD', padding: 15, borderRadius: 25, marginBottom: 15 },
    btn: { width: '100%', backgroundColor: '#76944C', padding: 15, borderRadius: 25, alignItems: 'center' },
    btnText: { color: 'white', fontWeight: 'bold' },
    link: { marginTop: 20, color: '#666' }
});

export default LoginScreen;