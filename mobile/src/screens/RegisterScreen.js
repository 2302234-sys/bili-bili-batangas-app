import React, { useState } from 'react';
import { View, Text, TextInput, TouchableOpacity, StyleSheet, ScrollView, Alert, ImageBackground } from 'react-native';
import api, { IMG_URL } from '../services/api';

const RegisterScreen = ({ navigation }) => {
    const [userType, setUserType] = useState('customer');
    const [firstName, setFirstName] = useState('');
    const [lastName, setLastName] = useState('');
    const [phone, setPhone] = useState('');
    const [email, setEmail] = useState('');
    const [password, setPassword] = useState('');
    const [confirmPassword, setConfirmPassword] = useState('');
    const [address, setAddress] = useState('');
    const [loading, setLoading] = useState(false);

    const handleRegister = async () => {
        if (!firstName || !lastName || !phone || !email || !password || !address) {
            return Alert.alert('Error', 'Please fill all fields');
        }
        if (password !== confirmPassword) {
            return Alert.alert('Error', 'Passwords do not match');
        }

        setLoading(true);
        const formData = new FormData();
        formData.append('userType', userType);
        formData.append('firstName', firstName);
        formData.append('lastName', lastName);
        formData.append('phone', phone);
        formData.append('email', email);
        formData.append('password', password);
        formData.append('address', address);
        
        // Critical: Set placeholders so we can detect "Incomplete" accounts later
        if (userType === 'vendor') formData.append('storeName', 'Pending');
        if (userType === 'rider') formData.append('vehicleType', 'Pending');

        try {
            const res = await api.post('/register.php', formData);
            
            if (res.data.success) {
                if (userType === 'customer') {
                    Alert.alert('Success', 'Account created!', [
                        { text: 'Login Now', onPress: () => navigation.replace('Login') }
                    ]);
                } 
                else if (userType === 'vendor') {
                    Alert.alert('Step 1 Complete', 'Please continue to business details.', [
                        { text: 'Next Step', onPress: () => navigation.replace('VendorRegistrationScreen') }
                    ]);
                } 
                else if (userType === 'rider') {
                    Alert.alert('Step 1 Complete', 'Please continue to vehicle details.', [
                        { text: 'Next Step', onPress: () => navigation.replace('RiderRegistrationScreen') }
                    ]);
                }
            } else {
                Alert.alert('Registration Failed', res.data.message);
            }
        } catch (error) {
            Alert.alert('Error', 'Network error occurred');
        } finally {
            setLoading(false);
        }
    };

    return (
        <ImageBackground source={{ uri: `${IMG_URL}/pics/login.png` }} style={styles.background} resizeMode="cover">
            <View style={styles.overlay}>
                {/* Fixed ScrollView to Center Content */}
                <ScrollView contentContainerStyle={styles.scrollContainer} showsVerticalScrollIndicator={false}>
                    
                    <Text style={styles.title}>Create Account</Text>

                    <Text style={styles.label}>I am a:</Text>
                    <View style={styles.typeContainer}>
                        {['customer', 'vendor', 'rider'].map((type) => (
                            <TouchableOpacity 
                                key={type} 
                                style={[styles.typeBtn, userType === type && styles.typeBtnActive]} 
                                onPress={() => setUserType(type)}>
                                <Text style={[styles.typeText, userType === type && styles.typeTextActive]}>
                                    {type.charAt(0).toUpperCase() + type.slice(1)}
                                </Text>
                            </TouchableOpacity>
                        ))}
                    </View>

                    <TextInput style={styles.input} placeholder="First Name" value={firstName} onChangeText={setFirstName} placeholderTextColor="#666" />
                    <TextInput style={styles.input} placeholder="Last Name" value={lastName} onChangeText={setLastName} placeholderTextColor="#666" />
                    <TextInput style={styles.input} placeholder="Phone" value={phone} onChangeText={setPhone} keyboardType="phone-pad" placeholderTextColor="#666" />
                    <TextInput style={styles.input} placeholder="Email" value={email} onChangeText={setEmail} keyboardType="email-address" placeholderTextColor="#666" />
                    <TextInput style={styles.input} placeholder="Address" value={address} onChangeText={setAddress} placeholderTextColor="#666" />
                    <TextInput style={styles.input} placeholder="Password" value={password} onChangeText={setPassword} secureTextEntry placeholderTextColor="#666" />
                    <TextInput style={styles.input} placeholder="Confirm Password" value={confirmPassword} onChangeText={setConfirmPassword} secureTextEntry placeholderTextColor="#666" />

                    <TouchableOpacity style={styles.btn} onPress={handleRegister} disabled={loading}>
                        <Text style={styles.btnText}>{loading ? 'Creating...' : userType === 'customer' ? 'SIGN UP' : 'NEXT STEP'}</Text>
                    </TouchableOpacity>

                    <TouchableOpacity onPress={() => navigation.navigate('Login')}>
                        <Text style={styles.link}>Already have an account? Login</Text>
                    </TouchableOpacity>
                    
                    {/* Add bottom padding to ensure scrollability on small screens */}
                    <View style={{height: 20}} /> 
                </ScrollView>
            </View>
        </ImageBackground>
    );
};

const styles = StyleSheet.create({
    background: { flex: 1 },
    overlay: { flex: 1, backgroundColor: 'rgba(0,0,0,0.5)' }, // Slightly darker for better visibility
    
    // Updated Container Logic for Perfect Centering
    scrollContainer: { 
        flexGrow: 1, 
        justifyContent: 'center', 
        alignItems: 'center', 
        paddingHorizontal: 30,
        paddingVertical: 40 
    },

    title: { fontSize: 32, fontWeight: 'bold', color: '#FFF', marginBottom: 30, textAlign: 'center' },
    label: { color: '#FFF', alignSelf: 'flex-start', marginLeft: 5, marginBottom: 10, fontWeight: 'bold', fontSize: 16 },
    
    typeContainer: { flexDirection: 'row', width: '100%', marginBottom: 20, justifyContent: 'space-between', backgroundColor: 'rgba(255,255,255,0.2)', borderRadius: 15, padding: 5 },
    typeBtn: { flex: 1, paddingVertical: 12, marginHorizontal: 2, borderRadius: 12, alignItems: 'center' },
    typeBtnActive: { backgroundColor: '#FFD21F' },
    typeText: { color: '#FFF', fontWeight: 'bold', fontSize: 13 },
    typeTextActive: { color: '#385E1E' },
    
    input: { width: '100%', backgroundColor: '#FFF', padding: 15, borderRadius: 15, marginBottom: 12, fontSize: 16, color: '#333' },
    
    btn: { width: '100%', backgroundColor: '#FFD21F', padding: 16, borderRadius: 25, alignItems: 'center', marginTop: 15, shadowColor: "#000", shadowOffset: {width:0, height:2}, shadowOpacity:0.3, shadowRadius:3, elevation:5 },
    btnText: { fontWeight: 'bold', color: '#385E1E', fontSize: 18 },
    
    link: { color: '#FFF', marginTop: 25, fontWeight: 'bold', fontSize: 15, textDecorationLine: 'underline' }
});

export default RegisterScreen;