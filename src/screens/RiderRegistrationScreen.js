import React, { useState } from 'react';
import { View, Text, TextInput, TouchableOpacity, StyleSheet, ScrollView, Alert, Image, ImageBackground } from 'react-native';
import * as ImagePicker from 'expo-image-picker';
import { Ionicons } from '@expo/vector-icons';
import api, { IMG_URL } from '../services/api';

const RiderRegistrationScreen = ({ navigation }) => {
    const [vehiclePlate, setVehiclePlate] = useState('');
    const [licenseImage, setLicenseImage] = useState(null);
    const [loading, setLoading] = useState(false);

    // Function to pick the Driver's License image
    const pickImage = async () => {
        let result = await ImagePicker.launchImageLibraryAsync({
            mediaTypes: ImagePicker.MediaTypeOptions.Images,
            allowsEditing: true,
            aspect: [4, 3],
            quality: 0.5,
        });

        if (!result.canceled) {
            setLicenseImage(result.assets[0].uri);
        }
    };

    const handleSubmit = async () => {
        if (!vehiclePlate || !licenseImage) {
            return Alert.alert("Missing Fields", "Please enter your plate number and upload your license.");
        }

        setLoading(true);
        const formData = new FormData();
        formData.append('vehiclePlate', vehiclePlate);

        let filename = licenseImage.split('/').pop();
        let match = /\.(\w+)$/.exec(filename);
        let type = match ? `image/${match[1]}` : `image`;
        formData.append('licenseFile', { uri: licenseImage, name: filename, type });

        try {
            const res = await api.post('/rider_complete_registration.php', formData, {
                 headers: { 'Content-Type': 'multipart/form-data' },
            });

            if (res.data.success) {
                Alert.alert("Success!", "Application submitted. Please wait for admin approval.", [
                    { text: "OK", onPress: () => navigation.replace('PendingScreen') }
                ]);
            } else {
                Alert.alert("Error", res.data.message || "Registration failed.");
            }
        } catch (error) {
            console.log("Rider Regis Error:", error);
            Alert.alert("Error", "Network error occurred.");
        } finally {
            setLoading(false);
        }
    };

    return (
        <ImageBackground source={{ uri: `${IMG_URL}/pics/bg.png` }} style={styles.background} resizeMode="cover">
            <ScrollView contentContainerStyle={styles.centerContainer} showsVerticalScrollIndicator={false}>
                <View style={styles.card}>
                    <View style={styles.iconHeader}>
                        <Ionicons name="bicycle" size={50} color="#76944C" />
                    </View>
                    <Text style={styles.header}>Step 2: Rider Details</Text>
                    <Text style={styles.subHeader}>Complete your profile to start delivering.</Text>

                    <Text style={styles.label}>Vehicle Plate Number *</Text>
                    <TextInput 
                        style={styles.input} 
                        value={vehiclePlate} 
                        onChangeText={setVehiclePlate} 
                        placeholder="e.g. ABC 1234" 
                    />

                    <Text style={styles.label}>Upload Driver's License *</Text>
                    <TouchableOpacity style={styles.uploadBtn} onPress={pickImage}>
                        {licenseImage ? (
                            <Image source={{ uri: licenseImage }} style={styles.previewImage} />
                        ) : (
                            <View style={{ alignItems: 'center' }}>
                                <Ionicons name="card-outline" size={40} color="#76944C" />
                                <Text style={{ color: '#76944C', marginTop: 5 }}>Tap to Upload License</Text>
                            </View>
                        )}
                    </TouchableOpacity>

                    <TouchableOpacity style={styles.submitBtn} onPress={handleSubmit} disabled={loading}>
                        <Text style={styles.submitText}>{loading ? "Submitting..." : "Submit Application"}</Text>
                    </TouchableOpacity>
                </View>
            </ScrollView>
        </ImageBackground>
    );
};

const styles = StyleSheet.create({
    background: { flex: 1 },
    // Centering Logic
    centerContainer: { flexGrow: 1, justifyContent: 'center', padding: 20 },
    
    card: { backgroundColor: 'white', padding: 25, borderRadius: 20, elevation: 8, shadowColor: "#000", shadowOffset: { width: 0, height: 2 }, shadowOpacity: 0.2, shadowRadius: 4 },
    
    iconHeader: { alignSelf: 'center', marginBottom: 10, backgroundColor: '#F1F8E9', padding: 15, borderRadius: 50 },
    header: { fontSize: 24, fontWeight: 'bold', color: '#385E1E', textAlign: 'center', marginBottom: 5 },
    subHeader: { textAlign: 'center', color: '#666', marginBottom: 25 },
    
    label: { fontWeight: 'bold', marginTop: 15, marginBottom: 8, color: '#333', fontSize: 14 },
    input: { borderWidth: 1, borderColor: '#DDD', padding: 14, borderRadius: 12, backgroundColor: '#FAFAFA', fontSize: 16 },
    
    uploadBtn: { height: 180, borderWidth: 2, borderColor: '#76944C', borderStyle: 'dashed', borderRadius: 15, justifyContent: 'center', alignItems: 'center', backgroundColor: '#F9FBE7', marginTop: 5 },
    previewImage: { width: '100%', height: '100%', borderRadius: 12, resizeMode: 'contain' },
    
    submitBtn: { backgroundColor: '#76944C', padding: 16, borderRadius: 12, alignItems: 'center', marginTop: 30, shadowColor: "#76944C", shadowOffset: {width:0, height:4}, shadowOpacity:0.3, shadowRadius:5, elevation:5 },
    submitText: { color: 'white', fontWeight: 'bold', fontSize: 18, letterSpacing: 1 }
});

export default RiderRegistrationScreen;