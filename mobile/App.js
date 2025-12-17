import React from 'react';
import { View, Text, StyleSheet } from 'react-native';
import { NavigationContainer } from '@react-navigation/native';
import { createStackNavigator } from '@react-navigation/stack';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import LoginScreen from './src/screens/loginScreen';
import PendingScreen from './src/screens/PendingScreen';
import RegisterScreen from './src/screens/RegisterScreen';
import VendorRegistrationScreen from './src/screens/VendorRegistrationScreen'; // NEW
import RiderRegistrationScreen from './src/screens/RiderRegistrationScreen';   // NEW

import CustomerDashboard from './src/screens/CustomerDashboard';
import CartScreen from './src/screens/CartScreen';
import VendorDashboard from './src/screens/VendorDashboard';
import RiderDashboard from './src/screens/RiderDashboard';

// --- Placeholder Dashboards ---
// We will replace these with real files later
const DashboardPlaceholder = ({ route }) => (
  <View style={styles.dashContainer}>
    <Text style={styles.dashTitle}>{route.name}</Text>
    <Text>Welcome! You are logged in.</Text>
  </View>
);

const Stack = createStackNavigator();

export default function App() {
  return (
    <SafeAreaProvider>
      <NavigationContainer>
        <Stack.Navigator initialRouteName="Login" screenOptions={{ headerShown: false }}>
          
          <Stack.Screen name="Login" component={LoginScreen} />
          <Stack.Screen name="Register" component={RegisterScreen} />
          <Stack.Screen name="PendingScreen" component={PendingScreen} />
          
          <Stack.Screen name="VendorRegistrationScreen" component={VendorRegistrationScreen} />
          <Stack.Screen name="RiderRegistrationScreen" component={RiderRegistrationScreen} />
          
          
          {/* These are the screens the App was looking for! */}
          <Stack.Screen name="CustomerDashboard" component={CustomerDashboard} /> 
          <Stack.Screen name="RiderDashboard" component={RiderDashboard} />
          <Stack.Screen name="CartScreen" component={CartScreen} />
          <Stack.Screen name="VendorDashboard" component={VendorDashboard} />

        </Stack.Navigator>
      </NavigationContainer>
    </SafeAreaProvider>
  );
}

const styles = StyleSheet.create({
  dashContainer: { flex: 1, justifyContent: 'center', alignItems: 'center', backgroundColor: '#fff' },
  dashTitle: { fontSize: 24, fontWeight: 'bold', color: '#76944C', marginBottom: 10 }
});