import React, { useEffect, useState } from 'react';
import { View, Text, StyleSheet, ActivityIndicator, TouchableOpacity, Alert, ImageBackground } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import api, { IMG_URL } from '../services/api';
import AsyncStorage from '@react-native-async-storage/async-storage';

const PendingScreen = ({ navigation }) => {
    const [status, setStatus] = useState('loading'); // loading, pending, approved, rejected

    useEffect(() => {
        checkStatus();
        const interval = setInterval(checkStatus, 5000); // Check every 5 seconds
        return () => clearInterval(interval);
    }, []);

    const checkStatus = async () => {
        try {
            // 1. First, check if the profile is INCOMPLETE (Step 2 missing)
            const userRes = await api.get('/get_current_user.php');
            
            if (userRes.data.success) {
                const user = userRes.data.user;

                // CHECK VENDOR STEP 2
                // Note: Checking 'Pending' or empty string just in case
                if (user.user_type === 'vendor' && (user.stall_name === 'Pending' || user.stall_name === '')) {
                    navigation.replace('VendorRegistrationScreen');
                    return; 
                }

                // CHECK RIDER STEP 2
                // Checking vehicle_plate OR vehicle_type depending on what your DB saved
                if (user.user_type === 'rider' && (user.vehicle_plate === 'Pending' || user.vehicle_type === 'Pending')) {
                    navigation.replace('RiderRegistrationScreen');
                    return;
                }
            }

            // 2. If profile is complete, check Admin Approval Status
            const res = await api.get('/check_user_status.php');
            if (res.data.success) {
                if (res.data.approved) {
                    setStatus('approved');
                    setTimeout(() => {
                        if (res.data.redirect.includes('vendor')) navigation.replace('VendorDashboard');
                        else if (res.data.redirect.includes('rider')) navigation.replace('RiderDashboard');
                        else navigation.replace('CustomerDashboard');
                    }, 2000);
                } else if (res.data.status === 'rejected') {
                    setStatus('rejected');
                } else {
                    setStatus('pending');
                }
            } else {
                // Not logged in
                navigation.replace('Login');
            }
        } catch (error) {
            console.log("Status check error", error);
        }
    };

    const handleLogout = async () => {
        try {
            await api.get('/logout.php');
        } catch(e) {}
        navigation.replace('Login');
    };

    const renderContent = () => {
        if (status === 'loading') return <ActivityIndicator size="large" color="#76944C" />;
        
        if (status === 'approved') {
            return (
                <View style={styles.card}>
                    <Ionicons name="checkmark-circle" size={80} color="#4CAF50" />
                    <Text style={styles.title}>Approved! 🎉</Text>
                    <Text style={styles.message}>Your application has been approved. Redirecting you now...</Text>
                </View>
            );
        }

        if (status === 'rejected') {
            return (
                <View style={styles.card}>
                    <Ionicons name="close-circle" size={80} color="#F44336" />
                    <Text style={styles.title}>Application Rejected</Text>
                    <Text style={styles.message}>Unfortunately, your application was not approved. Please contact support.</Text>
                    <TouchableOpacity style={styles.btn} onPress={handleLogout}>
                        <Text style={styles.btnText}>LOGOUT</Text>
                    </TouchableOpacity>
                </View>
            );
        }

        return (
            <View style={styles.card}>
                <Ionicons name="hourglass" size={80} color="#FFC107" />
                <Text style={styles.title}>Application Pending</Text>
                <Text style={styles.message}>We're reviewing your application details. We'll notify you once it's approved.</Text>
                <TouchableOpacity style={styles.btn} onPress={checkStatus}>
                    <Text style={styles.btnText}>CHECK AGAIN</Text>
                </TouchableOpacity>
                <TouchableOpacity style={[styles.btn, {backgroundColor:'#999', marginTop:10}]} onPress={handleLogout}>
                    <Text style={styles.btnText}>LOGOUT</Text>
                </TouchableOpacity>
            </View>
        );
    };

    return (
        <ImageBackground source={{ uri: `${IMG_URL}/pics/bg.png` }} style={styles.container} resizeMode="cover">
            {renderContent()}
        </ImageBackground>
    );
};

const styles = StyleSheet.create({
    container: { flex: 1, justifyContent: 'center', alignItems: 'center', padding: 20 },
    card: { backgroundColor: 'white', padding: 30, borderRadius: 20, alignItems: 'center', width: '100%', elevation: 5 },
    title: { fontSize: 24, fontWeight: 'bold', color: '#333', marginTop: 15, marginBottom: 10 },
    message: { textAlign: 'center', color: '#666', marginBottom: 20, lineHeight: 22 },
    btn: { backgroundColor: '#76944C', padding: 15, borderRadius: 10, width: '100%', alignItems: 'center' },
    btnText: { color: 'white', fontWeight: 'bold' }
});

export default PendingScreen;